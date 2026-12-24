<?php

namespace App\Services\Klaviyo;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

/**
 * Thin client for the Klaviyo REST API (M6-S10, lists + segments M6-S19), revision `services.klaviyo.revision`.
 *
 * A non-2xx answer or a network error throws KlaviyoException (endpoint + status + error codes only;
 * Laravel's ConnectionException is never let out, its message holds the URL and so the addresses in it). Neither the private key nor an e-mail address is ever put into
 * an exception message or the log.
 */
class KlaviyoClient
{
    public const TIMEOUT_SECONDS = 20;

    /** Klaviyo limits: bulk import 10,000, bulk subscribe 1,000 profiles, `any(email,…)` filter 100. */
    public const BATCH = 100;

    /** Pages followed per suppression filter (100 profiles each); hitting it throws (cursor kept). */
    public const MAX_PAGES = 200;

    public function hasKey(): bool
    {
        return filled(config('services.klaviyo.private_key'));
    }

    /**
     * Ids of every list of the account.
     *
     * @return list<string>
     */
    public function listIds(): array
    {
        $ids = [];
        $this->each('lists', ['page[size]' => 10], function (array $list) use (&$ids) {
            $ids[] = (string) ($list['id'] ?? '');
        });

        return array_values(array_filter($ids));
    }

    /**
     * Id of the list / segment with exactly this name, null without one.
     *
     * @param  'lists'|'segments'  $kind
     */
    public function findByName(string $kind, string $name): ?string
    {
        $response = $this->send($kind, fn (PendingRequest $http) => $http->get('/api/'.$kind, ['filter' => 'equals(name,"'.$name.'")']));
        $id = $response->json('data.0.id');

        return is_string($id) && $id !== '' ? $id : null;
    }

    /** Single opt-in (David 2026-11-15: no confirmation e-mail). */
    public function createList(string $name): string
    {
        return $this->create('lists', 'list', ['name' => $name, 'opt_in_process' => 'single_opt_in']);
    }

    /** @param  list<array<string, mixed>>  $conditions  ALL must hold (one condition per group) */
    public function createSegment(string $name, array $conditions): string
    {
        return $this->create('segments', 'segment', ['name' => $name, 'definition' => [
            'condition_groups' => array_map(fn (array $c) => ['conditions' => [$c]], $conditions),
        ]]);
    }

    /** @param  array<string, mixed>  $attributes */
    private function create(string $endpoint, string $type, array $attributes): string
    {
        $response = $this->send($endpoint, fn (PendingRequest $http) => $http->post('/api/'.$endpoint, ['data' => ['type' => $type, 'attributes' => $attributes]]));
        $id = $response->json('data.id');
        if (! is_string($id) || $id === '') {
            throw new KlaviyoException($endpoint, $response->status(), ['no_id']);
        }

        return $id;
    }

    /**
     * Create or update profiles (email + custom properties) — no consent change.
     *
     * @param  list<array{email: string, properties: array<string, mixed>}>  $profiles
     */
    public function importProfiles(array $profiles): void
    {
        $this->send('profile-bulk-import-jobs', fn (PendingRequest $http) => $http->post('/api/profile-bulk-import-jobs', [
            'data' => [
                'type' => 'profile-bulk-import-job',
                'attributes' => ['profiles' => ['data' => array_map(fn (array $p) => [
                    'type' => 'profile',
                    'attributes' => ['email' => $p['email'], 'properties' => $p['properties']],
                ], $profiles)]],
            ],
        ]));
    }

    /**
     * Subscribe e-mails to marketing on one list as a HISTORICAL import with the time the person
     * consented: Klaviyo then sends no confirmation e-mail and skips the list's »Added to list«
     * flows, so nobody gets a welcome e-mail days after signing up (David 2026-12-24).
     *
     * Klaviyo lifts an earlier unsubscribe on this call: pass an address marketingStatus() reports
     * as blocked only with a consent the person gave AFTER they left.
     *
     * It refuses a time later than the subscription a profile already has: see `since` there.
     *
     * @param  array<string, Carbon>  $consentedAt  e-mail => time of the consent (in the past)
     */
    public function subscribe(string $listId, array $consentedAt): void
    {
        $profiles = [];
        foreach ($consentedAt as $email => $at) {
            $profiles[] = ['type' => 'profile', 'attributes' => [
                'email' => (string) $email,
                'subscriptions' => ['email' => ['marketing' => ['consent' => 'SUBSCRIBED', 'consented_at' => $at->copy()->utc()->format('Y-m-d\TH:i:s\Z')]]],
            ]];
        }
        $this->send('profile-subscription-bulk-create-jobs', fn (PendingRequest $http) => $http->post('/api/profile-subscription-bulk-create-jobs', [
            'data' => [
                'type' => 'profile-subscription-bulk-create-job',
                'attributes' => [
                    'custom_source' => 'PetPrep (server sync)',
                    'historical_import' => true,
                    'profiles' => ['data' => $profiles],
                ],
                'relationships' => ['list' => ['data' => ['type' => 'list', 'id' => $listId]]],
            ],
        ]));
    }

    /**
     * How these addresses (lower case) stand with e-mail marketing at Klaviyo.
     *
     * `since`: the subscribed ones => when Klaviyo says they subscribed.
     *
     * `blocked`: addresses Klaviyo must NOT get a subscription for: unsubscribed, suppressed, or in
     * any state other than »subscribed« / »never subscribed«. An address without a profile is absent.
     * The value is the time the person left (now when unknown, or when the address bounces or complained
     * and no later consent may bring it back); null = only waiting, e.g. for a confirmation.
     *
     * @param  list<string>  $emails  at most BATCH
     * @return array{blocked: array<string, Carbon|null>, since: array<string, Carbon>}
     */
    public function marketingStatus(array $emails): array
    {
        $list = implode(',', array_map(fn (string $e) => '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $e).'"', $emails));
        $out = ['blocked' => [], 'since' => []];
        $this->each('profiles', ['filter' => "any(email,[{$list}])", 'additional-fields[profile]' => 'subscriptions', 'page[size]' => 100], function (array $p) use (&$out) {
            $email = strtolower((string) data_get($p, 'attributes.email'));
            $m = data_get($p, 'attributes.subscriptions.email.marketing', []);
            $consent = strtoupper((string) data_get($m, 'consent', ''));
            $suppressed = ! empty(data_get($m, 'suppression')) || ! empty(data_get($m, 'list_suppressions'));
            if ($email !== '' && ($suppressed || ! in_array($consent, ['', 'SUBSCRIBED', 'NEVER_SUBSCRIBED'], true))) {
                $final = collect([...(array) data_get($m, 'suppression', []), ...(array) data_get($m, 'list_suppressions', [])])->pluck('reason')
                    ->intersect(['HARD_BOUNCE', 'INVALID_EMAIL', 'SPAM_COMPLAINT'])->isNotEmpty();
                $changed = data_get($m, 'consent_timestamp') ?? data_get($m, 'last_updated');
                $out['blocked'][$email] = match (true) {
                    ! $suppressed && $consent !== 'UNSUBSCRIBED' => null,
                    $final => now(),
                    default => $this->suppressionTime($p) ?? ($changed ? Carbon::parse($changed, 'UTC') : now()),
                };
            } elseif ($email !== '' && $consent === 'SUBSCRIBED' && data_get($m, 'consent_timestamp')) {
                $out['since'][$email] = Carbon::parse(data_get($m, 'consent_timestamp'), 'UTC')->utc();
            }
        });

        return $out;
    }

    /**
     * E-mail addresses that stopped e-mail marketing after `$since`: suppressed in the whole account
     * (unsubscribe, bounce, spam complaint …) or on one of `$listIds`.
     *
     * @param  list<string>  $listIds
     * @return array<string, Carbon> lower-case e-mail → suppression time
     */
    public function suppressedSince(Carbon $since, array $listIds): array
    {
        $at = $since->copy()->utc()->format('Y-m-d\TH:i:s\Z');
        $filters = ["greater-than(subscriptions.email.marketing.suppression.timestamp,{$at})"];
        foreach ($listIds as $id) {
            $filters[] = "and(equals(subscriptions.email.marketing.list_suppressions.list_id,\"{$id}\"),greater-than(subscriptions.email.marketing.list_suppressions.timestamp,{$at}))";
        }
        $out = [];
        foreach ($filters as $filter) {
            $this->each('profiles', ['filter' => $filter, 'additional-fields[profile]' => 'subscriptions', 'page[size]' => 100], function (array $p) use (&$out) {
                $email = strtolower((string) data_get($p, 'attributes.email'));
                $time = $this->suppressionTime($p);
                if ($email !== '' && $time !== null && (! isset($out[$email]) || $time->gt($out[$email]))) {
                    $out[$email] = $time;
                }
            });
        }

        return $out;
    }

    /** Ask Klaviyo to delete every profile with this e-mail (asynchronous on their side). */
    public function requestDeletion(string $email): void
    {
        $this->send('data-privacy-deletion-jobs', fn (PendingRequest $http) => $http->post('/api/data-privacy-deletion-jobs', [
            'data' => [
                'type' => 'data-privacy-deletion-job',
                'attributes' => ['profile' => ['data' => ['type' => 'profile', 'attributes' => ['email' => $email]]]],
            ],
        ]));
    }

    /**
     * GET a listing and follow `links.next` — the next link already carries the filter and
     * the cursor, so it is requested as is (no query array: that would replace its query string).
     *
     * @param  array<string, mixed>  $query
     * @param  callable(array<string, mixed>): void  $each
     */
    private function each(string $endpoint, array $query, callable $each): void
    {
        $response = $this->send($endpoint, fn (PendingRequest $http) => $http->get('/api/'.$endpoint, $query));
        for ($page = 1; ; $page++) {
            $json = $response->json();
            foreach ($json['data'] ?? [] as $item) {
                if (is_array($item)) {
                    $each($item);
                }
            }
            $next = data_get($json, 'links.next');
            if (! is_string($next) || $next === '') {
                return;
            }
            if ($page >= self::MAX_PAGES) {
                throw new KlaviyoException($endpoint, 0, ['page_limit']);
            }
            // Only ever follow Klaviyo's own host with our key (QA m9).
            if (parse_url($next, PHP_URL_HOST) !== parse_url((string) config('services.klaviyo.base_url'), PHP_URL_HOST)) {
                throw new KlaviyoException($endpoint, 0, ['foreign_next_link']);
            }
            $response = $this->send($endpoint, fn (PendingRequest $http) => $http->get($next));
        }
    }

    /** @param  callable(PendingRequest): Response  $call */
    private function send(string $endpoint, callable $call): Response
    {
        try {
            $response = $call($this->request());
        } catch (ConnectionException) {
            // Not chained: the original message holds the URL.
            throw new KlaviyoException($endpoint, 0, ['network']);
        }
        if ($response->successful()) {
            return $response;
        }
        $errors = (array) $response->json('errors', []);
        $codes = collect($errors)->pluck('code')->filter(fn ($c) => is_string($c))->unique()->values()->all();

        throw new KlaviyoException($endpoint, $response->status(), $codes, KlaviyoException::reasons($errors));
    }

    /** @param  array<string, mixed>  $profile */
    private function suppressionTime(array $profile): ?Carbon
    {
        $times = [];
        $global = data_get($profile, 'attributes.subscriptions.email.marketing.suppression');
        foreach (is_array($global) && array_is_list($global) ? $global : [$global] as $s) {
            if (is_array($s) && isset($s['timestamp'])) {
                $times[] = Carbon::parse($s['timestamp'], 'UTC');
            }
        }
        foreach ((array) data_get($profile, 'attributes.subscriptions.email.marketing.list_suppressions', []) as $s) {
            if (is_array($s) && isset($s['timestamp'])) {
                $times[] = Carbon::parse($s['timestamp'], 'UTC');
            }
        }

        return $times === [] ? null : collect($times)->sort()->last()->utc();
    }

    private function request(): PendingRequest
    {
        return Http::baseUrl((string) config('services.klaviyo.base_url'))
            ->timeout(self::TIMEOUT_SECONDS)
            ->withHeaders([
                'Authorization' => 'Klaviyo-API-Key '.config('services.klaviyo.private_key'),
                'revision' => (string) config('services.klaviyo.revision'),
                'Accept' => 'application/vnd.api+json',
            ])
            ->contentType('application/vnd.api+json');
    }
}
