<?php

namespace App\Services\Lifecycle;

use App\Enums\AppFeature;
use App\Enums\CertificateOutcome;
use App\Enums\CertificateReason;
use App\Enums\FamilyRole;
use App\Enums\FeatureMode;
use App\Enums\LifecycleEmailKind;
use App\Enums\PetPlan;
use App\Models\ChallengeCertificate;
use App\Models\Family;
use App\Models\LifecycleEmail;
use App\Models\OutboundEmail;
use App\Models\Pet;
use App\Models\PetStatusPeriod;
use App\Models\User;
use App\Services\AppSettingsService;
use App\Services\ChapterService;
use App\Services\UpgradeReminderService;
use App\Support\EmailDomain;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Service e-mails to parents from our own server (M6-S20, David 2026-12-24: »da sami pošiljamo …
 * ne prek Klaviyo«). `emails:lifecycle` every 15 minutes puts them in `outbound_emails`, `emails:send`
 * sends them. Off until the admin switch `lifecycle_emails` (AppFeature) is on.
 *
 *  - TrialEnding: the last 24 h of the family's 7-day trial.
 *  - TrialEnded: the first {@see self::ENDED_WINDOW_HOURS} h after it, while unpaid.
 *  - ChildInactive: no child acted for {@see self::INACTIVE_HOURS} h of game time (parent pause, holiday,
 *    vet and payment lock do not count). A pet moves to the virtual shelter after 24 h at 0 %, about a day
 *    and a half after the last care, so a later e-mail would come too late. Once per silence and at most once per
 *    {@see self::INACTIVE_REST_DAYS} days and pet.
 *  - ChallengeFinished: a certificate / report row was written in the last {@see self::FINISHED_WINDOW_HOURS} h.
 *
 * Who: every parent of the family with a VERIFIED, real address who has not switched the reminders
 * off. When: 08–20 on the family's clock. Every window is short, so switching the feature on never
 * sends old news. One event = one e-mail per parent (`lifecycle_emails` unique key).
 * Logs carry ids only.
 */
class LifecycleEmailService
{
    public const FROM_HOUR = 8;

    public const UNTIL_HOUR = 20;

    public const ENDED_WINDOW_HOURS = 48;

    public const INACTIVE_HOURS = 24;

    /** Longer silences are old news (or a family that left). */
    public const INACTIVE_MAX_HOURS = 72;

    public const INACTIVE_REST_DAYS = 7;

    public const FINISHED_WINDOW_HOURS = 72;

    /** The queue row (address, HTML with the pet's name) of a finished service e-mail is deleted after this. */
    public const KEEP_DAYS = 90;

    /** @var array<int, bool> */
    private array $familyOn = [];

    public function __construct(
        private readonly AppSettingsService $settings,
        private readonly LifecycleEmailComposer $composer,
        private readonly UpgradeReminderService $firstWeek,
        private readonly EmailDomain $domains,
    ) {}

    /** @return array<string, int> queued e-mails per kind */
    public function processDue(?CarbonInterface $now = null): array
    {
        $now = CarbonImmutable::instance($now ?? now())->utc();
        $queued = array_fill_keys(array_column(LifecycleEmailKind::cases(), 'value'), 0);
        $this->prune($now);
        if ($this->settings->storedAppFeatures()['modes'][AppFeature::LifecycleEmails->value] === FeatureMode::Off) {
            return $queued;
        }
        $this->familyOn = [];

        if (Pet::paymentsEnforced()) {
            $ending = $this->trialPets()->where('trial_ends_at', '>', $now)->where('trial_ends_at', '<=', $now->addDay());
            $queued[LifecycleEmailKind::TrialEnding->value] = $this->each($ending, $now,
                fn (Pet $pet): int => $this->queue($pet, LifecycleEmailKind::TrialEnding, "trial_ending:{$pet->id}", [
                    'ends_at' => $pet->trial_ends_at, 'days' => $this->caredDays($pet, $now),
                ]));
            $ended = $this->trialPets()->where('trial_ends_at', '<=', $now)->where('trial_ends_at', '>', $now->subHours(self::ENDED_WINDOW_HOURS));
            $queued[LifecycleEmailKind::TrialEnded->value] = $this->each($ended, $now,
                fn (Pet $pet): int => $this->queue($pet, LifecycleEmailKind::TrialEnded, "trial_ended:{$pet->id}"));
        }
        $queued[LifecycleEmailKind::ChildInactive->value] = $this->each($this->silentPets($now), $now,
            fn (Pet $pet): int => $this->childInactive($pet, $now));
        $queued[LifecycleEmailKind::ChallengeFinished->value] = $this->each($this->finishedPets($now), $now,
            fn (Pet $pet): int => $this->challengeFinished($pet, $now));

        return $queued;
    }

    /**
     * Checked right before sending (a retry can be hours late): the switch is still on for the family,
     * the parent still belongs to it, still wants the e-mail, still has this address, and the news is
     * still true. A row without its decision (pruned) is never sent.
     */
    public function stillApplies(OutboundEmail $email): bool
    {
        $row = LifecycleEmail::with(['user', 'pet'])->where('outbound_email_id', $email->id)->first();
        if ($row === null || $row->pet === null || ! $this->accepts($row->user)
            || User::normalizeEmail((string) $row->user->email) !== User::normalizeEmail($email->to_address)) {
            return false;
        }
        $pet = $row->pet;
        $family = $pet->family;
        if ($family === null || ! $family->parents()->whereKey($row->user_id)->exists()
            || ! $this->settings->appFeatureEnabled(AppFeature::LifecycleEmails, $family)) {
            return false;
        }

        return match ($row->kind) {
            LifecycleEmailKind::TrialEnding => $pet->inRunningTrial() && $pet->is_active && ! $pet->is_game_over,
            LifecycleEmailKind::TrialEnded => $pet->challenge_paid_at === null && $pet->is_active && ! $pet->is_game_over,
            LifecycleEmailKind::ChildInactive => $pet->is_active && ! $pet->is_game_over && ! $pet->isFrozen()
                && ! app(ChapterService::class)->careFinished($pet)
                && $this->silentHours($pet, CarbonImmutable::now()) >= self::INACTIVE_HOURS,
            LifecycleEmailKind::ChallengeFinished => true,
        };
    }

    /** Null = may go now; otherwise the next 8:00 on the family's clock (a retry must not arrive at night). */
    public function postponedUntil(OutboundEmail $email): ?CarbonImmutable
    {
        $family = LifecycleEmail::with('pet.family')->where('outbound_email_id', $email->id)->first()?->pet?->family;
        if ($family === null) {
            return null;
        }
        $local = CarbonImmutable::now()->setTimezone($family->timezone);
        if ($this->inWindow($local)) {
            return null;
        }
        $day = $local->hour < self::FROM_HOUR ? $local : $local->addDay();

        return $day->setTime(self::FROM_HOUR, 0)->utc();
    }

    private function inWindow(CarbonImmutable $local): bool
    {
        return $local->hour >= self::FROM_HOUR && $local->hour < self::UNTIL_HOUR;
    }

    /** @return Builder<Pet> */
    private function trialPets(): Builder
    {
        return Pet::born()
            ->where('trial_granted', true)
            ->where('plan', PetPlan::Challenge->value)
            ->whereNull('challenge_paid_at')
            ->where('is_active', true)
            ->where('is_game_over', false);
    }

    /**
     * Pets nobody cared for lately. A superset: silentHours() decides (pauses do not count).
     *
     * @return Builder<Pet>
     */
    private function silentPets(CarbonImmutable $now): Builder
    {
        return Pet::born()
            ->where('is_active', true)
            ->where('is_game_over', false)
            ->where('is_hard_stopped', false)
            ->whereNull('payment_locked_at')
            ->where('born_at', '<=', $now->subHours(self::INACTIVE_HOURS))
            ->whereNotExists(fn ($q) => $this->childActions($q)->where('a.created_at', '>', $now->subHours(self::INACTIVE_HOURS)))
            // The challenge is over: nobody has to care any more.
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('challenge_certificates as cc')
                ->whereColumn('cc.pet_id', 'pets.id')->whereColumn('cc.chapter', 'pets.chapter'));
    }

    /** @return Builder<Pet> */
    private function finishedPets(CarbonImmutable $now): Builder
    {
        return Pet::query()->whereExists(fn ($q) => $q->selectRaw('1')->from('challenge_certificates as cc')
            ->whereColumn('cc.pet_id', 'pets.id')->where('cc.notified_at', '>', $now->subHours(self::FINISHED_WINDOW_HOURS)));
    }

    /** Care by a child of the pet's family (`a` = activities_log). */
    private function childActions(QueryBuilder $q): QueryBuilder
    {
        return $q->selectRaw('1')->from('activities_log as a')
            ->join('family_user as fu', 'fu.user_id', '=', 'a.actor_user_id')
            ->whereColumn('a.pet_id', 'pets.id')->whereColumn('fu.family_id', 'pets.family_id')
            ->where('fu.role', FamilyRole::Child->value);
    }

    /**
     * @param  Builder<Pet>  $pets
     * @param  callable(Pet): int  $decide  returns the e-mails it queued
     */
    private function each(Builder $pets, CarbonImmutable $now, callable $decide): int
    {
        $count = 0;
        $pets->with('family')->chunkById(200, function (Collection $chunk) use ($now, $decide, &$count): void {
            /** @var Pet $pet */
            foreach ($chunk as $pet) {
                try {
                    if ($this->mayWriteNow($pet->family, $now)) {
                        $count += $decide($pet);
                    }
                } catch (Throwable $e) {
                    Log::error('LifecycleEmails: pet failed', ['pet_id' => $pet->id, 'error' => class_basename($e)]);
                    report($e);
                }
            }
        });

        return $count;
    }

    private function mayWriteNow(?Family $family, CarbonImmutable $now): bool
    {
        if ($family === null) {
            return false;
        }

        return $this->inWindow($now->setTimezone($family->timezone))
            && ($this->familyOn[$family->id] ??= $this->settings->appFeatureEnabled(AppFeature::LifecycleEmails, $family));
    }

    private function childInactive(Pet $pet, CarbonImmutable $now): int
    {
        if ($pet->isFrozen()) {
            return 0; // at the vet: the child cannot act now
        }
        if (app(ChapterService::class)->careFinished($pet, $now)) {
            return 0; // M6-C09: the challenge / chapter is over, the pet cannot go to the shelter any more
        }
        $hours = $this->silentHours($pet, $now);
        if ($hours < self::INACTIVE_HOURS || $hours >= self::INACTIVE_MAX_HOURS) {
            return 0;
        }

        $key = "child_inactive:{$pet->id}:".$this->lastCareAt($pet)->getTimestamp();
        // Only an EARLIER silence starts the rest: a parent missed in this one still gets the e-mail.
        $resting = LifecycleEmail::where('pet_id', $pet->id)->where('kind', LifecycleEmailKind::ChildInactive->value)
            ->where('dedupe_key', '!=', $key)->where('created_at', '>', $now->subDays(self::INACTIVE_REST_DAYS))->exists();

        return $resting ? 0 : $this->queue($pet, LifecycleEmailKind::ChildInactive, $key);
    }

    /** One e-mail per pet, chapter, outcome and day: siblings who finish together share it. */
    private function challengeFinished(Pet $pet, CarbonImmutable $now): int
    {
        $rows = ChallengeCertificate::where('pet_id', $pet->id)
            ->where('notified_at', '>', $now->subHours(self::FINISHED_WINDOW_HOURS))->orderBy('id')->get();

        return $rows->sum(function (ChallengeCertificate $row) use ($pet): int {
            $variant = match (true) {
                $row->outcome === CertificateOutcome::Certificate => LifecycleEmailComposer::VARIANT_CERTIFICATE,
                $row->reason === CertificateReason::GameOver => LifecycleEmailComposer::VARIANT_GAME_OVER,
                default => LifecycleEmailComposer::VARIANT_REPORT,
            };
            $day = substr((string) $row->completed_local_date, 0, 10);

            return $this->queue($pet, LifecycleEmailKind::ChallengeFinished, "finished:{$pet->id}:{$row->chapter}:{$variant}:{$day}", ['variant' => $variant]);
        });
    }

    /**
     * One queue row per parent who accepts it and did not get this event yet.
     *
     * @param  array{variant?: string, ends_at?: CarbonInterface, days?: array{0: int, 1: int}|null}  $data
     */
    private function queue(Pet $pet, LifecycleEmailKind $kind, string $key, array $data = []): int
    {
        $count = 0;
        foreach ($pet->family->parents()->get() as $parent) {
            /** @var User $parent */
            if (! $this->accepts($parent) || LifecycleEmail::where('user_id', $parent->id)->where('dedupe_key', $key)->exists()) {
                continue;
            }
            $locale = LifecycleEmailComposer::localeOf($parent);
            $mail = $this->composer->compose($parent, $pet, $kind, $locale, $data);
            DB::transaction(function () use ($parent, $pet, $kind, $key, $locale, $mail): void {
                // First: a parallel run fails here on the unique key and queues nothing.
                $row = LifecycleEmail::create(['user_id' => $parent->id, 'pet_id' => $pet->id, 'kind' => $kind, 'dedupe_key' => $key]);
                $email = OutboundEmail::create([
                    'kind' => $kind->value,
                    'user_id' => $parent->id,
                    'to_address' => $parent->email,
                    'to_name' => $parent->name,
                    'subject' => $mail['subject'],
                    'html' => $mail['html'],
                    'text' => $mail['text'],
                    'locale' => $locale,
                    'status' => OutboundEmail::STATUS_PENDING,
                    'next_attempt_at' => now(),
                ]);
                $row->update(['outbound_email_id' => $email->id]);
            });
            $count++;
        }

        return $count;
    }

    /** A verified, real address of a parent who did not switch the reminders off. */
    private function accepts(?User $parent): bool
    {
        return $parent !== null && $parent->isParent() && $parent->lifecycle_emails_off_at === null
            && $parent->email_verified_at !== null && (string) $parent->email !== ''
            && ! $this->domains->isReserved((string) substr(strrchr('@'.$parent->email, '@') ?: '', 1));
    }

    private function lastCareAt(Pet $pet): CarbonImmutable
    {
        $children = DB::table('family_user')->where('family_id', $pet->family_id)->where('role', FamilyRole::Child->value)->pluck('user_id');
        $last = DB::table('activities_log')->where('pet_id', $pet->id)->whereIn('actor_user_id', $children)->max('created_at');
        $born = CarbonImmutable::instance($pet->born_at)->utc();

        return $last === null ? $born : CarbonImmutable::parse((string) $last, 'UTC')->max($born);
    }

    /** Hours since the last care by a child, without the time nobody could care (pause, vet, payment lock). */
    private function silentHours(Pet $pet, CarbonImmutable $now): float
    {
        $from = $this->lastCareAt($pet)->getTimestamp();
        $until = $now->getTimestamp();
        $paused = 0;
        $covered = $from;
        $periods = PetStatusPeriod::where('pet_id', $pet->id)->where('started_at', '<', $now)
            ->where(fn ($q) => $q->whereNull('ended_at')->orWhere('ended_at', '>', CarbonImmutable::createFromTimestampUTC($from)))
            ->orderBy('started_at')->get();
        foreach ($periods as $period) {
            $start = max($covered, $period->started_at->getTimestamp()); // overlapping pauses count once
            $end = min($until, $period->ended_at?->getTimestamp() ?? $until);
            if ($end > $start) {
                $paused += $end - $start;
                $covered = $end;
            }
        }

        return ($until - $from - $paused) / 3600;
    }

    /**
     * »5 / 7«: on how many pet-local days of the first week so far one child cared for the pet.
     *
     * @return array{0: int, 1: int}|null
     */
    private function caredDays(Pet $pet, CarbonImmutable $now): ?array
    {
        $days = $this->firstWeek->activeDaysByChild($pet);
        if ($days === []) {
            return null;
        }
        $tz = $pet->effectiveTimezone();
        $born = CarbonImmutable::instance($pet->born_at)->setTimezone($tz)->startOfDay();
        $total = (int) round($born->diffInDays($now->setTimezone($tz)->startOfDay())) + 1;

        return [max($days), min(UpgradeReminderService::DAYS, $total)];
    }

    /** Finished queue rows of service e-mails do not stay for ever (the decision row does, without content). */
    private function prune(CarbonImmutable $now): void
    {
        OutboundEmail::whereIn('kind', array_column(LifecycleEmailKind::cases(), 'value'))
            ->whereIn('status', [OutboundEmail::STATUS_SENT, OutboundEmail::STATUS_FAILED, OutboundEmail::STATUS_CANCELLED])
            ->where('created_at', '<', $now->subDays(self::KEEP_DAYS))->delete();
    }
}
