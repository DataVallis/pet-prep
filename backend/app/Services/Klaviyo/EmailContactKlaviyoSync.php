<?php

namespace App\Services\Klaviyo;

use App\Models\EmailContact;
use App\Models\EmailSignup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Website e-mail contacts → Klaviyo (M6-S10, ROADMAP; David 2026-11-17). One run:
 *
 * 1. **Unsubscribes first:** every address Klaviyo suppressed (unsubscribe, bounce, spam complaint,
 *    removed from the PetPrep list) since the last run (minus 2 h overlap) gets `unsubscribed_at`
 *    here. Cursor in the cache (moved only after a complete pull); without it the last 30 days.
 * 2. **Push:** contacts with a WEBSITE consent (a signup whose consent version is in
 *    EmailContact::CONSENT_VERSIONS — the app's »Obvestite me« is never sent) for a purpose in
 *    PURPOSES (early access; newsletter only once the news start), no `unsubscribed_at`,
 *    new or changed since the last push: profile properties are created / updated (only what the
 *    privacy policy names: language, page, breed + what was signed up for and dates). A contact is
 *    subscribed once, on its first push, and only when Klaviyo has no marketing history for it
 *    (never subscribed — the website's own early-access subscribe and any unsubscribe are left
 *    alone). The subscription is a normal one, so the list's double opt-in applies.
 *    (Coordinator default 2026-12-13 while David is away: website consents only + double opt-in;
 *    David can widen it.)
 * 3. `provider_synced_at` = start of the run − 1 s, so a signup arriving during the run is sent next
 *    time. A batch Klaviyo refuses with a non-retryable 4xx is logged (status + count, no e-mails)
 *    and skipped; 429 / 5xx / network errors stop the run and the job retries.
 */
class EmailContactKlaviyoSync
{
    public const CURSOR_KEY = 'klaviyo:suppressions-since';

    /** Contacts pushed per run (the hourly schedule catches up on larger backlogs). */
    public const MAX_PER_RUN = 500;

    public const OVERLAP_MINUTES = 120;

    /**
     * Purposes sent for now. The privacy policy says newsletter sign-ups (quiz, calculator) stay on
     * our server until PetPrep starts sending news — add `newsletter` here (and update the policy
     * text) when David starts the news.
     */
    public const PURPOSES = ['early_access'];

    public function __construct(private readonly KlaviyoClient $klaviyo) {}

    /** @return array{unsubscribed: int, updated: int, subscribed: int, skipped: int}|null null = not configured */
    public function run(): ?array
    {
        if (! $this->klaviyo->isConfigured()) {
            return null;
        }
        $startedAt = now()->startOfSecond();
        $syncedAt = $startedAt->copy()->subSecond();

        $unsubscribed = $this->pullUnsubscribes($startedAt);

        $counts = ['updated' => 0, 'subscribed' => 0, 'skipped' => 0];
        EmailContact::query()
            ->whereNull('unsubscribed_at')
            ->where(fn ($q) => $q->whereNull('provider_synced_at')->orWhereColumn('last_seen_at', '>', 'provider_synced_at'))
            ->where('last_seen_at', '<', $startedAt)
            ->whereHas('signups', fn ($q) => $this->sendable($q))
            ->orderBy('id')
            ->limit(self::MAX_PER_RUN)
            ->with(['signups' => fn ($q) => $this->sendable($q)])
            ->get()
            ->chunk(KlaviyoClient::BATCH)
            ->each(function (Collection $batch) use ($syncedAt, &$counts) {
                try {
                    $this->pushBatch($batch, $syncedAt, $counts);
                } catch (KlaviyoException $e) {
                    if ($e->isRetryable()) {
                        throw $e;
                    }
                    $counts['skipped'] += $batch->count();
                    Log::warning('Klaviyo refused a batch of contacts; skipped until they change.', ['endpoint' => $e->endpoint, 'status' => $e->status, 'codes' => $e->codes, 'contacts' => $batch->count()]);
                }
            });

        return ['unsubscribed' => $unsubscribed, ...$counts];
    }

    /**
     * @param  Collection<int, EmailContact>  $batch
     * @param  array{updated: int, subscribed: int, skipped: int}  $counts
     */
    private function pushBatch(Collection $batch, Carbon $syncedAt, array &$counts): void
    {
        $new = $batch->filter(fn (EmailContact $c) => $c->provider_synced_at === null);
        // Ask before importing: the import itself would create the profiles.
        $known = $new->isNotEmpty() ? $this->klaviyo->knownToMarketing($new->pluck('email')->values()->all()) : [];

        $this->klaviyo->importProfiles($batch->map(fn (EmailContact $c) => $this->profile($c))->values()->all());
        $toSubscribe = $new->reject(fn (EmailContact $c) => isset($known[$c->email]))->pluck('email')->values()->all();
        if ($toSubscribe !== []) {
            $this->klaviyo->subscribe($toSubscribe);
        }
        EmailContact::whereKey($batch->modelKeys())->update(['provider_synced_at' => $syncedAt]);
        $counts['updated'] += $batch->count() - count($toSubscribe);
        $counts['subscribed'] += count($toSubscribe);
    }

    /** Website consent (never the app's »Obvestite me«) for a purpose we send today. */
    /**
     * @param  Builder<EmailSignup>|HasMany<EmailSignup, EmailContact>  $query
     * @return Builder<EmailSignup>|HasMany<EmailSignup, EmailContact>
     */
    private function sendable($query)
    {
        return $query->whereIn('consent_version', EmailContact::CONSENT_VERSIONS)->whereIn('purpose', self::PURPOSES);
    }

    private function pullUnsubscribes(Carbon $startedAt): int
    {
        $cursor = Cache::get(self::CURSOR_KEY);
        // Klaviyo's profile index lags behind its suppressions: re-read a generous window (idempotent).
        $since = ($cursor ? Carbon::parse($cursor, 'UTC') : $startedAt->copy()->subDays(30))->subMinutes(self::OVERLAP_MINUTES);

        $count = 0;
        foreach ($this->klaviyo->suppressedSince($since) as $email => $at) {
            $count += EmailContact::where('email', $email)->whereNull('unsubscribed_at')->update(['unsubscribed_at' => $at]);
        }
        Cache::forever(self::CURSOR_KEY, $startedAt->toIso8601String());

        return $count;
    }

    /** @return array{email: string, properties: array<string, mixed>} */
    private function profile(EmailContact $c): array
    {
        /** @var Collection<int, EmailSignup> $s website-consent signups, oldest first */
        $s = $c->signups->sortBy('created_at')->values();
        $latest = fn (string $field) => $s->pluck($field)->filter()->last();

        // Same property names as the website's own early-access subscribe (src/lib/klaviyo.ts).
        return [
            'email' => $c->email,
            'properties' => array_filter([
                'petprep_language' => $latest('locale'),
                'petprep_signup_page' => $latest('page_path'),
                'petprep_breed' => $latest('breed'),
                'petprep_purposes' => $s->pluck('purpose')->filter()->unique()->values()->all(),
                'petprep_signups' => $s->count(),
                'petprep_first_seen' => $c->first_seen_at->toIso8601String(),
                'petprep_last_seen' => $c->last_seen_at->toIso8601String(),
            ], fn ($v) => $v !== null),
        ];
    }
}
