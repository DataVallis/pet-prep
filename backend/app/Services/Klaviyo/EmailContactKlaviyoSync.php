<?php

namespace App\Services\Klaviyo;

use App\Jobs\DeleteKlaviyoProfile;
use App\Models\EmailContact;
use App\Models\KlaviyoObject;
use App\Models\KlaviyoProfile;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Everyone who agreed to news → Klaviyo (M6-S10, M6-S19; David 2026-12-24). One run:
 *
 * 1. **Orphans:** an address we sent that KlaviyoAudience no longer allows (account deleted, e-mail
 *    changed, family marked internal, objection) → its Klaviyo profile is deleted.
 * 2. **Lists** are created or found (KlaviyoCatalog); no list id has to be configured.
 * 3. **Unsubscribes:** every address Klaviyo suppressed since the last run (minus 2 h overlap) gets
 *    `unsubscribed_at` here and loses the consent given in the app. Cursor in the cache, moved only after a complete pull; without it the whole history. An
 *    unsubscribe seen while subscribing is written down here too.
 * 4. **Push:** every address of KlaviyoAudience whose payload hash changed: the profile with its
 *    properties, then the subscription, once per list, as a historical import — Klaviyo sends nothing
 *    (David 2026-12-24) — and never after an unsubscribe here or in Klaviyo, unless the parent said
 *    yes in the app AFTER it. An unsubscribed person's profile is not updated any more either.
 * 5. **Segments** that are still missing are created.
 *
 * A single address the profile import or a subscription refuses (400 / 422; Klaviyo turns down the
 * whole request for one bad address) is logged (status, codes, reason, no e-mail) and skipped until it
 * changes. When most of a batch is refused, our request is wrong: nobody is marked as done and the
 * run fails. Any other error (429, 5xx, network, missing scope) stops
 * the run and the job retries.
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
            KlaviyoProfile::query()->update(['payload_hash' => null, 'lists' => '[]']);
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
                ->reject(fn (array $p, string $email) => $p['unsubscribed'] || $states->get($email)?->payload_hash === $this->hash($p))
                ->take($left);
            $left -= $changed->count();

            foreach ($changed->chunk(KlaviyoClient::BATCH) as $batch) {
                $this->pushBatch($batch, $states, $lists, $counts);
            }
            if ($left <= 0) {
                return;
            }
        }
    }

    /**
     * @param  Collection<string, array{properties: array<string, mixed>, lists: array<string, Carbon>, unsubscribed: bool, app_consent_at: Carbon|null}>  $batch
     * @param  Collection<string, KlaviyoProfile>  $states
     * @param  array<string, string>  $lists
     * @param  array{deleted: int, unsubscribed: int, updated: int, subscribed: int, skipped: int, segments: int}  $counts
     */
    private function pushBatch(Collection $batch, Collection $states, array $lists, array &$counts): void
    {
        $refused = $this->isolateRefused($batch, fn (Collection $part) => $this->klaviyo->importProfiles(
            $part->map(fn (array $p, string $email) => ['email' => $email, 'properties' => $p['properties']])->values()->all()));
        $batch = $this->skipRefused($refused, $batch, $counts);

        // Consents not handled yet.
        $pending = $batch->map(fn (array $p, string $email) => array_diff_key($p['lists'], array_flip($states->get($email)->lists ?? [])))
            ->filter();
        $subscribed = [];
        if ($pending->isNotEmpty()) {
            $status = $this->klaviyo->marketingStatus($pending->keys()->all());
            foreach (array_intersect_key($status['blocked'], $pending->all()) as $email => $left) {
                if ($left !== null) {
                    // Remembered here, so a deleted profile or another Klaviyo account never brings them back.
                    $counts['unsubscribed'] += $this->markLeft($email, $left);
                }
                // Only a yes in the app AFTER they left counts, and only for the news, never an older sign-up.
                $again = $left !== null && $batch[$email]['app_consent_at']?->gt($left);
                $pending[$email] = $again ? array_intersect_key($pending[$email], ['newsletter' => true]) : [];
            }
            // One date per person, the earliest: Klaviyo keeps one subscription for the whole account and
            // refuses a consent dated after it (a second list, or a website form that subscribed them before us).
            $since = $pending->map(fn (array $l, string $email) => collect($l)->push($status['since'][$email] ?? null)->filter()->sort()->first());
            foreach ($lists as $purpose => $listId) {
                $consents = $pending->map(fn (array $l, string $email) => isset($l[$purpose]) ? $since[$email] : null)->filter()->all();
                if ($consents !== []) {
                    $refused = $this->isolateRefused(collect($consents), fn (Collection $part) => $this->klaviyo->subscribe($listId, $part->all()));
                    $subscribed += array_diff_key($consents, $refused);
                    $batch = $this->skipRefused($refused, $batch, $counts);
                    $pending = $pending->diffKeys($refused);
                }
            }
        }

        foreach ($batch as $email => $p) {
            KlaviyoProfile::updateOrCreate(['email' => $email], [
                'payload_hash' => $this->hash($p),
                'lists' => array_keys($p['lists']),
                'synced_at' => now(),
            ]);
        }
        EmailContact::whereIn('email', $batch->keys())->update(['provider_synced_at' => now()]);
        $counts['subscribed'] += count($subscribed);
        $counts['updated'] += $batch->count() - count($subscribed);
    }

    /**
     * Sends a batch. One address Klaviyo does not accept must not hold back the other 99: a refused
     * batch is halved until the bad address stands alone. Most of them refused = our request is wrong.
     *
     * @template T
     *
     * @param  Collection<string, T>  $batch  keyed by e-mail
     * @param  callable(Collection<string, T>): void  $send
     * @return array<string, KlaviyoException> the refused addresses
     */
    private function isolateRefused(Collection $batch, callable $send): array
    {
        $try = function (Collection $part) use (&$try, $send): array {
            try {
                $send($part);

                return [];
            } catch (KlaviyoException $e) {
                if (! $e->isRefusal()) {
                    throw $e; // throttled, down, or a key without the needed scope
                }
                if ($part->count() === 1) {
                    return [(string) $part->keys()->first() => $e];
                }

                return $part->chunk((int) ceil($part->count() / 2))->flatMap(fn (Collection $half) => $try($half))->all();
            }
        };
        $refused = $try($batch);
        if (count($refused) > 1 && count($refused) * 2 >= $batch->count()) {
            throw reset($refused);
        }

        return $refused;
    }

    /**
     * Remembers refused addresses, so they are tried again only when their data changes.
     *
     * @param  array<string, KlaviyoException>  $refused
     * @param  Collection<string, array{properties: array<string, mixed>, lists: array<string, Carbon>, unsubscribed: bool, app_consent_at: Carbon|null}>  $batch
     * @param  array{deleted: int, unsubscribed: int, updated: int, subscribed: int, skipped: int, segments: int}  $counts
     * @return Collection<string, array{properties: array<string, mixed>, lists: array<string, Carbon>, unsubscribed: bool, app_consent_at: Carbon|null}> the batch without them
     */
    private function skipRefused(array $refused, Collection $batch, array &$counts): Collection
    {
        foreach ($refused as $email => $e) {
            KlaviyoProfile::updateOrCreate(['email' => $email], ['payload_hash' => $this->hash($batch[$email])]);
            $counts['skipped']++;
            Log::warning('Klaviyo refused an address; skipped until it changes.', ['endpoint' => $e->endpoint, 'status' => $e->status, 'codes' => $e->codes, 'reasons' => $e->reasons]);
        }

        return $batch->diffKeys($refused);
    }

    /** @param  array{properties: array<string, mixed>, lists: array<string, Carbon>, unsubscribed: bool, app_consent_at: Carbon|null}  $profile */
    private function hash(array $profile): string
    {
        // The number: raise it to send everyone once more (2 = the people refused for their consent date, 2026-12-24).
        return hash('sha256', (string) json_encode([2, $profile['properties'], array_keys($profile['lists'])]));
    }

    /** @return Collection<int, string> every address we could send, lower-case; KlaviyoAudience decides which we may */
    private function emails(): Collection
    {
        return EmailContact::orderBy('id')->pluck('email')
            ->merge($this->audience->parents()->whereNotNull('news_consent_at')->whereNotNull('email_verified_at')->orderBy('id')->pluck('email')->map(fn (string $e) => strtolower($e)))
            ->unique()->values();
    }

    private function deleteOrphans(): int
    {
        $deleted = 0;
        KlaviyoProfile::whereNotNull('payload_hash')->chunkById(500, function (Collection $states) use (&$deleted) {
            $allowed = $this->audience->profiles($states->pluck('email'));
            foreach ($states->reject(fn (KlaviyoProfile $s) => $allowed->has($s->email)) as $state) {
                // An exclusion stays as long as the address may come back.
                $state->excluded_at === null ? $state->delete() : $state->update(['payload_hash' => null, 'lists' => []]);
                // Later, so an import Klaviyo is still working on cannot recreate the profile.
                DeleteKlaviyoProfile::dispatch($state->email)->delay(now()->addMinutes(10));
                $deleted++;
            }
        });
        // An erased address nobody uses here any more is forgotten completely.
        KlaviyoProfile::whereNull('payload_hash')
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('email_contacts')->whereColumn('email_contacts.email', 'klaviyo_profiles.email'))
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('users')->whereRaw('lower(users.email) = klaviyo_profiles.email'))
            ->delete();

        return $deleted;
    }

    /** @return list<string> languages of the website consents and of the parents who said yes in the app */
    private function languages(): array
    {
        return DB::table('email_signups')->whereIn('consent_version', EmailContact::CONSENT_VERSIONS)->whereNotNull('locale')->distinct()->pluck('locale')
            ->merge(DB::table('device_push_tokens')->whereNotNull('locale')
                ->whereIn('user_id', User::whereNotNull('news_consent_at')->select('id'))->distinct()->pluck('locale'))
            ->unique()->values()->all();
    }

    /** Unsubscribed in Klaviyo: no older consent, on the website or in the app, counts any more. */
    private function markLeft(string $email, Carbon $at): int
    {
        User::whereRaw('lower(email) = ?', [$email])->where('news_consent_at', '<=', $at)->update(['news_consent_at' => null, 'news_consent_version' => null]);

        return EmailContact::where('email', $email)->whereNull('unsubscribed_at')->update(['unsubscribed_at' => $at]);
    }

    /** @param  list<string>  $listIds */
    private function pullUnsubscribes(Carbon $startedAt, array $listIds): int
    {
        $cursor = Cache::get(self::CURSOR_KEY);
        // Klaviyo's profile index lags behind its suppressions: re-read a generous window (idempotent).
        // Without a cursor the whole history (PetPrep's first Klaviyo subscribe was in November 2026).
        $since = ($cursor ? Carbon::parse($cursor, 'UTC') : Carbon::parse('2026-01-01', 'UTC'))->subMinutes(self::OVERLAP_MINUTES);

        $count = 0;
        foreach ($this->klaviyo->suppressedSince($since, $listIds) as $email => $at) {
            $count += $this->markLeft($email, $at);
        }
        Cache::forever(self::CURSOR_KEY, $startedAt->toIso8601String());

        return $count;
    }
}
