<?php

namespace App\Services\Klaviyo;

use App\Jobs\DeleteKlaviyoProfile;
use App\Models\EmailContact;
use App\Models\KlaviyoObject;
use App\Models\KlaviyoProfile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * All our e-mail addresses → Klaviyo (M6-S10, M6-S19; David 2026-12-24 »da vse sinhronizira«). One run:
 *
 * 1. **Orphans:** an address that belongs to no contact and no app parent any more (account deleted,
 *    e-mail changed, family marked internal) → its Klaviyo profile is deleted.
 * 2. **Lists** are created or found (KlaviyoCatalog); no list id has to be configured.
 * 3. **Unsubscribes:** every address Klaviyo suppressed since the last run (minus 2 h overlap) gets
 *    `unsubscribed_at` here. Cursor in the cache, moved only after a complete pull; without it 30 days.
 * 4. **Push:** every contact and app parent (KlaviyoAudience) whose payload hash changed. Everyone gets
 *    a profile with properties; only a person with a website consent is subscribed, once per list, as a
 *    historical import — Klaviyo sends nothing (David 2026-12-24) — and never when they
 *    unsubscribed here or in Klaviyo.
 * 5. **Segments** that are still missing are created.
 *
 * An address Klaviyo refuses (400 / 422) is logged (status + codes, no e-mail) and skipped; any other
 * error (429, 5xx, network, missing scope) stops the run and the job retries.
 */
class EmailContactKlaviyoSync
{
    public const CURSOR_KEY = 'klaviyo:suppressions-since';

    /** Profiles pushed per run (the hourly schedule catches up on larger backlogs). */
    public const MAX_PER_RUN = 1000;

    public const OVERLAP_MINUTES = 120;

    public function __construct(
        private readonly KlaviyoClient $klaviyo,
        private readonly KlaviyoCatalog $catalog,
        private readonly KlaviyoAudience $audience,
    ) {}

    /** @return array{deleted: int, unsubscribed: int, updated: int, subscribed: int, skipped: int, segments: int}|null null = not configured */
    public function run(): ?array
    {
        // Also without a key: the address leaves our table and the deletion fails visibly (failed_jobs).
        $deleted = $this->deleteOrphans();
        if (! $this->klaviyo->hasKey()) {
            return null;
        }
        $startedAt = now()->startOfSecond();
        $counts = ['deleted' => $deleted, 'unsubscribed' => 0, 'updated' => 0, 'subscribed' => 0, 'skipped' => 0, 'segments' => 0];

        $existing = $this->klaviyo->listIds();
        $lists = $this->catalog->lists($existing);
        $counts['unsubscribed'] = $this->pullUnsubscribes($startedAt, array_values(array_unique([...$existing, ...$lists])));

        $this->pushChanged($lists, $counts);
        $counts['segments'] = $this->catalog->ensureSegments($this->languages());

        return $counts;
    }

    /** Forget what was sent and which lists / segments exist (new Klaviyo account). Exclusions stay. */
    public function forgetState(): void
    {
        DB::transaction(function () {
            KlaviyoProfile::whereNull('excluded_at')->delete();
            KlaviyoObject::query()->delete();
        });
        Cache::forget(self::CURSOR_KEY);
    }

    /**
     * @param  array<string, string>  $lists
     * @param  array{deleted: int, unsubscribed: int, updated: int, subscribed: int, skipped: int, segments: int}  $counts
     */
    private function pushChanged(array $lists, array &$counts): void
    {
        $left = self::MAX_PER_RUN;
        foreach ($this->emails()->chunk(500) as $emails) {
            $emails = $emails->values();
            $states = KlaviyoProfile::whereIn('email', $emails)->get()->keyBy('email');
            $changed = $this->audience->profiles($emails)
                ->reject(function (array $p, string $email) use ($states) {
                    $state = $states->get($email);
                    if ($state?->excluded_at !== null) {
                        // Erased on request; only a NEW sign-up on the website brings the address back.
                        return $p['contact_seen_at'] === null || $p['contact_seen_at']->lte($state->excluded_at);
                    }

                    return $state?->payload_hash === $this->hash($p);
                })
                ->take($left);
            $left -= $changed->count();

            foreach ($changed->chunk(KlaviyoClient::BATCH) as $batch) {
                $this->pushOrSplit($batch, $states, $lists, $counts);
            }
            if ($left <= 0) {
                return;
            }
        }
    }

    /**
     * One address Klaviyo does not accept must not hold back the other 99: a refused batch (400 / 422) is
     * halved until the bad address stands alone; that one is skipped until it changes.
     *
     * @param  Collection<string, array{properties: array<string, mixed>, lists: array<string, Carbon>, unsubscribed: bool, contact_seen_at: Carbon|null}>  $batch
     * @param  Collection<string, KlaviyoProfile>  $states
     * @param  array<string, string>  $lists
     * @param  array{deleted: int, unsubscribed: int, updated: int, subscribed: int, skipped: int, segments: int}  $counts
     */
    private function pushOrSplit(Collection $batch, Collection $states, array $lists, array &$counts): void
    {
        try {
            $this->pushBatch($batch, $states, $lists, $counts);
        } catch (KlaviyoException $e) {
            if (! in_array($e->status, [400, 422], true)) {
                throw $e; // throttled, down, or a key without the needed scope
            }
            if ($batch->count() > 1) {
                foreach ($batch->chunk((int) ceil($batch->count() / 2)) as $half) {
                    $this->pushOrSplit($half, $states, $lists, $counts);
                }

                return;
            }
            $email = (string) $batch->keys()->first();
            KlaviyoProfile::updateOrCreate(['email' => $email], ['payload_hash' => $this->hash($batch->first())]);
            $counts['skipped']++;
            Log::warning('Klaviyo refused a profile; skipped until it changes.', ['endpoint' => $e->endpoint, 'status' => $e->status, 'codes' => $e->codes]);
        }
    }

    /**
     * @param  Collection<string, array{properties: array<string, mixed>, lists: array<string, Carbon>, unsubscribed: bool, contact_seen_at: Carbon|null}>  $batch
     * @param  Collection<string, KlaviyoProfile>  $states
     * @param  array<string, string>  $lists
     * @param  array{deleted: int, unsubscribed: int, updated: int, subscribed: int, skipped: int, segments: int}  $counts
     */
    private function pushBatch(Collection $batch, Collection $states, array $lists, array &$counts): void
    {
        $this->klaviyo->importProfiles($batch->map(fn (array $p, string $email) => ['email' => $email, 'properties' => $p['properties']])->values()->all());

        // Consents not handled yet. An unsubscribed person is never offered to a list again.
        $pending = $batch->map(fn (array $p, string $email) => $p['unsubscribed'] ? [] : array_diff_key($p['lists'], array_flip($states->get($email)?->excluded_at === null ? ($states->get($email)->lists ?? []) : [])))
            ->filter();
        $subscribed = [];
        if ($pending->isNotEmpty()) {
            $blocked = $this->klaviyo->blockedFromMarketing($pending->keys()->all());
            foreach ($lists as $purpose => $listId) {
                $consents = $pending->reject(fn (array $l, string $email) => isset($blocked[$email]))
                    ->map(fn (array $l) => $l[$purpose] ?? null)->filter()->all();
                if ($consents !== []) {
                    $this->klaviyo->subscribe($listId, $consents);
                    $subscribed += $consents;
                }
            }
        }

        foreach ($batch as $email => $p) {
            KlaviyoProfile::updateOrCreate(['email' => $email], [
                'payload_hash' => $this->hash($p),
                'lists' => array_keys($p['lists']),
                'synced_at' => now(),
                'excluded_at' => null,
            ]);
        }
        EmailContact::whereIn('email', $batch->keys())->update(['provider_synced_at' => now()]);
        $counts['subscribed'] += count($subscribed);
        $counts['updated'] += $batch->count() - count($subscribed);
    }

    /** @param  array{properties: array<string, mixed>, lists: array<string, Carbon>, unsubscribed: bool, contact_seen_at: Carbon|null}  $profile */
    private function hash(array $profile): string
    {
        return hash('sha256', (string) json_encode([$profile['properties'], array_keys($profile['lists'])]));
    }

    /** @return Collection<int, string> every address that belongs in Klaviyo, lower-case */
    private function emails(): Collection
    {
        return EmailContact::orderBy('id')->pluck('email')
            ->merge($this->audience->parents()->orderBy('id')->pluck('email')->map(fn (string $e) => strtolower($e)))
            ->unique()->values();
    }

    private function deleteOrphans(): int
    {
        $orphans = KlaviyoProfile::pluck('email')->diff($this->emails());
        foreach ($orphans as $email) {
            KlaviyoProfile::where('email', $email)->delete();
            // Later, so an import Klaviyo is still working on cannot recreate the profile.
            DeleteKlaviyoProfile::dispatch($email)->delay(now()->addMinutes(10));
        }

        return $orphans->count();
    }

    /** @return list<string> languages that occur on the website sign-ups and app devices */
    private function languages(): array
    {
        return DB::table('email_signups')->whereNotNull('locale')->distinct()->pluck('locale')
            ->merge(DB::table('device_push_tokens')->whereNotNull('locale')->distinct()->pluck('locale'))
            ->unique()->values()->all();
    }

    /** @param  list<string>  $listIds */
    private function pullUnsubscribes(Carbon $startedAt, array $listIds): int
    {
        $cursor = Cache::get(self::CURSOR_KEY);
        // Klaviyo's profile index lags behind its suppressions: re-read a generous window (idempotent).
        $since = ($cursor ? Carbon::parse($cursor, 'UTC') : $startedAt->copy()->subDays(30))->subMinutes(self::OVERLAP_MINUTES);

        $count = 0;
        foreach ($this->klaviyo->suppressedSince($since, $listIds) as $email => $at) {
            $count += EmailContact::where('email', $email)->whereNull('unsubscribed_at')->update(['unsubscribed_at' => $at]);
        }
        Cache::forever(self::CURSOR_KEY, $startedAt->toIso8601String());

        return $count;
    }
}
