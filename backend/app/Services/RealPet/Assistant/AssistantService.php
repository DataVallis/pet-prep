<?php

namespace App\Services\RealPet\Assistant;

use App\Enums\AiSpendPurpose;
use App\Enums\AppFeature;
use App\Exceptions\RealPetException;
use App\Jobs\AnswerRealPetQuestion;
use App\Models\Family;
use App\Models\RealPet;
use App\Models\RealPetAssistantConsent;
use App\Models\RealPetAssistantMessage;
use App\Models\User;
use App\Services\AppSettingsService;
use App\Services\Media\AiCallException;
use App\Services\Media\FalGateway;
use App\Services\Media\MediaProfiles;
use App\Services\RealPet\RealPetAccess;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * AI assistant of the family's real pet, chat (M6-A01, PHASE2_SPEC §7). Parents only.
 *
 *  - Behind `real_pet` AND the small-feature switch `real_pet_assistant` (default off).
 *  - No question leaves the server without the parent's own running consent (CONSENT_VERSION).
 *  - Emergency words get a fixed answer at once: no AI, no cost, not counted.
 *  - One question at a time per pet; `monthly_messages` per family and family month; a failed
 *    answer is given back unless its AI call was paid. The counter is its own row, so deleting the chat never refills it.
 *  - The AI call runs in a queued job against its own budget (AiSpendPurpose::Assistant).
 */
class AssistantService
{
    /** Raise it when what is sent, or to whom, changes: every parent is asked again. */
    public const CONSENT_VERSION = '2026-12-25';

    /** An answer that did not arrive by then is failed (killed worker, lost job). */
    public const STALE_MINUTES = 5;

    public const HISTORY_LIMIT = 100;

    public function __construct(
        private readonly AppSettingsService $settings,
        private readonly RealPetAccess $access,
        private readonly EmergencySigns $signs,
        private readonly AssistantPrompt $prompt,
        private readonly FalGateway $gateway,
        private readonly MediaProfiles $profiles,
    ) {}

    public function enabledFor(?Family $family): bool
    {
        return $family !== null && $this->settings->realPetEnabledForFamily($family)
            && $this->settings->appFeatureEnabled(AppFeature::RealPetAssistant, $family);
    }

    public function hasConsent(User $parent): bool
    {
        return RealPetAssistantConsent::where('user_id', $parent->id)->where('version', self::CONSENT_VERSION)->whereNull('revoked_at')->exists();
    }

    /**
     * @param  string  $version  of the text the parent saw
     *
     * @throws RealPetException another version is current now
     */
    public function giveConsent(User $parent, string $version = self::CONSENT_VERSION): void
    {
        if ($version !== self::CONSENT_VERSION) {
            throw new RealPetException('assistant_consent_outdated', 'The consent text has changed. Show the current one.');
        }
        DB::transaction(function () use ($parent): void {
            User::whereKey($parent->id)->lockForUpdate()->first();
            if (! $this->hasConsent($parent)) {
                RealPetAssistantConsent::where('user_id', $parent->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
                RealPetAssistantConsent::create(['user_id' => $parent->id, 'version' => self::CONSENT_VERSION, 'accepted_at' => now()]);
            }
        });
    }

    public function withdrawConsent(User $parent): void
    {
        RealPetAssistantConsent::where('user_id', $parent->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
    }

    /**
     * @throws RealPetException
     */
    public function ask(RealPet $pet, User $parent, string $text, bool $notEmergency, string $locale): void
    {
        if (! $this->hasConsent($parent)) {
            throw new RealPetException('assistant_consent_required', 'Agree to the use of the AI assistant first.', 403);
        }
        $this->failStale($pet->id);
        $signs = $notEmergency ? [] : $this->signs->find($text);

        $answerId = DB::transaction(function () use ($pet, $parent, $text, $notEmergency, $locale, $signs): ?int {
            Family::whereKey($pet->family_id)->lockForUpdate()->first();
            $row = ['real_pet_id' => $pet->id, 'user_id' => $parent->id, 'locale' => $locale];
            $month = null;

            if ($signs === []) {
                if (RealPetAssistantMessage::where('real_pet_id', $pet->id)->whereIn('status', ['pending', 'running'])->exists()) {
                    throw new RealPetException('assistant_answer_pending', 'The assistant is still answering the last question.');
                }
                $month = $this->month($pet->family);
                if ($this->used($pet->family, $month) >= $this->limit()) {
                    throw new RealPetException('assistant_quota_reached', 'All questions of this month are used.');
                }
                DB::table('real_pet_assistant_usage')->insertOrIgnore(['family_id' => $pet->family_id, 'month' => $month, 'messages' => 0]);
                DB::table('real_pet_assistant_usage')->where('family_id', $pet->family_id)->where('month', $month)->increment('messages');
            }

            $question = RealPetAssistantMessage::create($row + ['role' => 'parent', 'status' => 'sent', 'text' => $text, 'not_emergency' => $notEmergency]);
            $answer = RealPetAssistantMessage::create($row + ['role' => 'assistant', 'reply_to_id' => $question->id] + ($signs === []
                ? ['status' => 'pending', 'usage_month' => $month]
                : ['status' => 'answered', 'source' => 'rule', 'urgency' => $signs === [EmergencySigns::PERSON] ? null : 'now', 'text' => $this->emergencyText($signs, $pet, $locale)]));

            return $signs === [] ? $answer->id : null;
        });

        if ($answerId !== null) {
            AnswerRealPetQuestion::dispatch($answerId);
        }
    }

    /** The queued AI call for one pending answer (AnswerRealPetQuestion). */
    public function answer(int $answerId): void
    {
        // Claim it, so a second delivery of the job cannot pay twice.
        if (RealPetAssistantMessage::whereKey($answerId)->where('status', 'pending')->update(['status' => 'running', 'updated_at' => now()]) !== 1) {
            return;
        }
        $answer = RealPetAssistantMessage::with(['realPet.family', 'question'])->findOrFail($answerId);
        $family = $answer->realPet->family;
        $parent = User::find($answer->user_id);

        // The switch, the subscription or the consent may have changed since the question.
        if ($answer->question === null || $parent === null || ! $this->enabledFor($family) || ! $this->access->canWrite($family) || ! $this->hasConsent($parent)) {
            $this->fail($answer, 'not_allowed', giveBack: true);

            return;
        }

        try {
            $profile = $this->profiles->assistant();
            $call = $this->gateway->run($profile, [
                'system_prompt' => $this->prompt->system($answer->locale),
                'prompt' => $this->prompt->user($answer->realPet, $answer->question, CarbonImmutable::now($family->timezone)),
            ] + $profile->params, AiSpendPurpose::Assistant, timeoutSeconds: AnswerRealPetQuestion::CALL_TIMEOUT);
        } catch (AiCallException $e) {
            // Never the question or the answer in a log.
            Log::warning('Real pet assistant: no answer', ['reason' => $e->reason->value]);
            // Sent but the answer got lost: the call is paid, so it counts (else one family could drain the shared budget).
            $this->fail($answer, $e->reason->value, giveBack: ! $e->outcomeUnknown);

            return;
        }

        $result = AssistantPrompt::parse(is_string($call['body']['output'] ?? null) ? $call['body']['output'] : '');
        if ($result === null) {
            Log::warning('Real pet assistant: the answer was not the agreed JSON');
            $this->fail($answer, 'invalid_response', giveBack: false);

            return;
        }
        if (AssistantPrompt::breaksMedicineRule($result['answer'])) {
            Log::warning('Real pet assistant: an answer with medicine advice was replaced');
            $result = [
                'urgency' => in_array($result['urgency'], ['now', 'today'], true) ? $result['urgency'] : 'today',
                'answer' => __('assistant.medicine', [], $answer->locale),
            ];
        }

        $answer->fill(['text' => $result['answer']]);
        RealPetAssistantMessage::whereKey($answer->id)->where('status', 'running')->update([
            'status' => 'answered', 'source' => 'ai', 'urgency' => $result['urgency'], 'text' => $answer->getAttributes()['text'], 'updated_at' => now(),
        ]);
    }

    /** Fail an answer once; the question goes back to the family's month only when the AI call cost nothing. */
    public function fail(RealPetAssistantMessage $answer, string $reason, bool $giveBack): void
    {
        DB::transaction(function () use ($answer, $reason, $giveBack): void {
            $failed = RealPetAssistantMessage::whereKey($answer->id)->whereIn('status', ['pending', 'running'])
                ->update(['status' => 'failed', 'failure' => mb_substr($reason, 0, 32), 'updated_at' => now()]);
            if ($failed === 1 && $giveBack && $answer->usage_month !== null) {
                DB::table('real_pet_assistant_usage')->where('family_id', $answer->realPet->family_id)
                    ->where('month', $answer->usage_month)->where('messages', '>', 0)->decrement('messages');
            }
        });
    }

    public function failStale(?int $petId = null): void
    {
        RealPetAssistantMessage::with('realPet')->whereIn('status', ['pending', 'running'])
            ->when($petId !== null, fn ($q) => $q->where('real_pet_id', $petId))
            // updated_at = asked (pending) or claimed (running: the call may be paid, so it counts).
            ->where('updated_at', '<', now()->subMinutes(self::STALE_MINUTES))
            ->limit(500)->get()->each(fn (RealPetAssistantMessage $m) => $this->fail($m, 'timed_out', giveBack: $m->status === 'pending'));
    }

    /** Delete the pet's whole chat; the month's counter stays. An answer on its way is dropped. */
    public function clear(RealPet $pet): void
    {
        RealPetAssistantMessage::where('real_pet_id', $pet->id)->delete();
    }

    /** @return int deleted rows older than the retention */
    public function prune(): int
    {
        return RealPetAssistantMessage::where('created_at', '<', now()->subDays(max(1, (int) config('assistant.retention_days'))))->delete();
    }

    /**
     * @return array{consent: array{accepted: bool, version: string}, quota: array{limit: int, used: int, resets_on: string}, retention_days: int, vet: array{name: string|null, phone: string|null}, messages: list<array<string, mixed>>}
     */
    public function payload(RealPet $pet, User $parent): array
    {
        $this->failStale($pet->id);
        $now = CarbonImmutable::now($pet->family->timezone);

        return [
            'consent' => ['accepted' => $this->hasConsent($parent), 'version' => self::CONSENT_VERSION],
            'quota' => [
                'limit' => $this->limit(),
                'used' => $this->used($pet->family, $this->month($pet->family)),
                'resets_on' => $now->startOfMonth()->addMonth()->toDateString(),
            ],
            'retention_days' => (int) config('assistant.retention_days'),
            'vet' => ['name' => $pet->vet_name, 'phone' => $pet->vet_phone],
            'messages' => RealPetAssistantMessage::where('real_pet_id', $pet->id)->orderByDesc('id')->limit(self::HISTORY_LIMIT)->get()
                ->reverse()->map(fn (RealPetAssistantMessage $m): array => [
                    'id' => $m->id,
                    'role' => $m->role,
                    'mine' => $m->user_id === $parent->id,
                    'status' => $m->status === 'running' ? 'pending' : $m->status,
                    'text' => $m->text,
                    'urgency' => $m->urgency,
                    'source' => $m->source,
                    'created_at' => $m->created_at?->toIso8601String(),
                ])->values()->all(),
        ];
    }

    /**
     * Data export (GDPR art. 15 / 20): the family's chats and its parents' consents.
     *
     * @param  Family|null  $family  null = a parent without a family: only their own messages
     * @param  list<int>  $parentIds
     * @return array{messages: list<array<string, mixed>>, consents: list<array<string, mixed>>}
     */
    public function exportFor(?Family $family, array $parentIds): array
    {
        return [
            'messages' => ($family === null ? RealPetAssistantMessage::whereIn('user_id', $parentIds) : $this->familyMessages($family))->orderBy('id')->get()->map(fn (RealPetAssistantMessage $m): array => [
                'real_pet_id' => $m->real_pet_id, 'user_id' => $m->user_id, 'role' => $m->role, 'status' => $m->status, 'text' => $m->text,
                'urgency' => $m->urgency, 'source' => $m->source, 'created_at' => $m->created_at?->toIso8601String(),
            ])->values()->all(),
            'consents' => RealPetAssistantConsent::whereIn('user_id', $parentIds)->orderBy('id')->get()->map(fn (RealPetAssistantConsent $c): array => [
                'user_id' => $c->user_id, 'version' => $c->version,
                'accepted_at' => $c->accepted_at->toIso8601String(), 'revoked_at' => $c->revoked_at?->toIso8601String(),
            ])->values()->all(),
        ];
    }

    public function exportRowCount(Family $family): int
    {
        return $this->familyMessages($family)->count();
    }

    /** @return Builder<RealPetAssistantMessage> */
    private function familyMessages(Family $family): Builder
    {
        return RealPetAssistantMessage::whereIn('real_pet_id', RealPet::where('family_id', $family->id)->select('id'));
    }

    /** @param list<string> $signs */
    private function emergencyText(array $signs, RealPet $pet, string $locale): string
    {
        $person = in_array(EmergencySigns::PERSON, $signs, true) ? __('assistant.person', [], $locale) : null;
        $signs = array_values(array_diff($signs, [EmergencySigns::PERSON]));
        if ($signs === []) {
            return (string) $person;
        }
        $vet = trim($pet->vet_name.' '.$pet->vet_phone);

        return implode(' ', array_filter([
            $person,
            __('assistant.emergency', ['signs' => implode(', ', array_map(fn (string $s): string => __('assistant.signs.'.$s, [], $locale), $signs))], $locale),
            $pet->vet_phone !== null ? __('assistant.your_vet', ['vet' => $vet], $locale) : null,
            in_array('poison', $signs, true) ? __('assistant.poison', [], $locale) : null,
        ]));
    }

    private function limit(): int
    {
        return max(0, (int) config('assistant.monthly_messages'));
    }

    private function month(Family $family): string
    {
        return CarbonImmutable::now($family->timezone)->format('Y-m');
    }

    private function used(Family $family, string $month): int
    {
        return (int) DB::table('real_pet_assistant_usage')->where('family_id', $family->id)->where('month', $month)->value('messages');
    }
}
