<?php

namespace App\Services\Media;

use App\Enums\AiCallFailure;
use App\Enums\AiSpendPurpose;
use App\Models\AiSpendLedger;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use LogicException;
use Throwable;

/**
 * The only class that sends requests to fal.ai (M4-02 / M4-07).
 *
 * Every call: profile enabled + API key → spend cap (AiSpendGuard::reserve,
 * fail closed) → HTTP → settle the ledger row. fal "exhausted balance"
 * (HTTP 402, or 401/403 mentioning balance / locked) becomes
 * AiCallFailure::FalBalance, logged once per hour and flagged for Filament.
 *
 * Call only from queued jobs, never inside a DB transaction (enforced: LogicException;
 * the ledger reservation commits before the HTTP request starts).
 *
 * Settlement (PR #22 review): void only when nothing reached fal (connect / DNS /
 * TLS failure before sending) or fal explicitly refused (4xx / 5xx answer);
 * a timeout or reset after sending keeps the cost (committed + http_error).
 */
class FalGateway
{
    public const SYNC_BASE_URL = 'https://fal.run';

    public const QUEUE_BASE_URL = 'https://queue.fal.run';

    /** fal Platform API (account billing, M5-T15) — free reads only. */
    public const PLATFORM_BASE_URL = 'https://api.fal.ai';

    /** poll(): result-read statuses that mean »try again later«, not »the request failed«. */
    public const TRANSIENT_RESULT_STATUSES = [502, 503, 504];

    public const BALANCE_FLAG_KEY = 'ai:fal_balance_exhausted_at';

    private const BALANCE_LOG_KEY = 'ai:fal_balance_logged';

    public function __construct(private readonly AiSpendGuard $guard) {}

    public function isEnabled(): bool
    {
        return filled(config('services.fal_ai.key'));
    }

    /**
     * Synchronous call: https://fal.run/{endpoint}. Returns the JSON body and latency.
     * Used for reference images, life-stage edits, breed portraits, the vision check and
     * the AI Lab. State KEY images and POSE images go through submit() since 2026-10-28
     * (Nano Banana Pro Edit took > 60 s and a timed-out call was billed but thrown away).
     *
     * @param  array<string, mixed>  $input
     * @return array{body: array<string, mixed>, latency_ms: int, cost_usd: float}
     *
     * @throws AiCallException
     */
    public function run(ModelProfile $profile, array $input, AiSpendPurpose $purpose, ?int $petId = null, ?int $labResultId = null, int $timeoutSeconds = 60, ?int $petMediaId = null, ?int $itemMediaId = null): array
    {
        $this->assertCallable($profile);
        $entry = $this->guard->reserve($profile, $purpose, $petId, $labResultId, $petMediaId, $itemMediaId);

        $started = hrtime(true);

        try {
            // M6-A01: fal keeps inputs and outputs for 90 days by default; a parent's question must not stay there.
            $http = $purpose === AiSpendPurpose::Assistant ? $this->http()->withHeaders(['X-Fal-Store-IO' => '0']) : $this->http();
            $response = $http->timeout($timeoutSeconds)->post(self::SYNC_BASE_URL.'/'.$profile->endpoint, $input);
        } catch (Throwable $e) {
            throw $this->transportFailure($e, $entry, $profile);
        }

        $latencyMs = (int) round((hrtime(true) - $started) / 1_000_000);

        $this->throwIfFailed($response, $profile, $entry);
        $this->guard->commit($entry, $response->header('x-fal-request-id') ?: null);
        Cache::forget(self::BALANCE_FLAG_KEY);

        $body = $response->json();

        return ['body' => is_array($body) ? $body : [], 'latency_ms' => $latencyMs, 'cost_usd' => (float) $entry->cost_usd];
    }

    /**
     * Queue submission (videos; key / pose images since 2026-10-28):
     * https://queue.fal.run/{endpoint}?fal_webhook=… — fal answers at once with a
     * request id; the result arrives on the signed webhook (or poll()).
     * `$timeoutSeconds` must stay below the calling job's timeout, so a slow answer
     * ends as a caught timeout (cost kept, outcome unknown) and never as a killed worker.
     *
     * @param  array<string, mixed>  $input
     * @return array{request_id: string, status_url: string|null, response_url: string|null, cost_usd: float}
     *
     * @throws AiCallException
     */
    public function submit(ModelProfile $profile, array $input, AiSpendPurpose $purpose, string $webhookUrl, ?int $petId = null, ?int $labResultId = null, ?int $petMediaId = null, int $timeoutSeconds = 120, ?int $itemMediaId = null): array
    {
        $this->assertCallable($profile);
        $entry = $this->guard->reserve($profile, $purpose, $petId, $labResultId, $petMediaId, $itemMediaId);

        try {
            $response = $this->http()
                ->timeout($timeoutSeconds)
                ->withQueryParameters(['fal_webhook' => $webhookUrl])
                ->post(self::QUEUE_BASE_URL.'/'.$profile->endpoint, $input);
        } catch (Throwable $e) {
            throw $this->transportFailure($e, $entry, $profile);
        }

        $this->throwIfFailed($response, $profile, $entry);

        $requestId = $response->json('request_id');

        if (! is_string($requestId) || $requestId === '') {
            // fal accepted (2xx) — it may run and bill the job even though we cannot track it.
            $this->guard->commit($entry, null, AiCallFailure::InvalidResponse);

            throw new AiCallException(AiCallFailure::InvalidResponse, 'fal.ai queue answer had no request_id.', (float) $entry->cost_usd, true);
        }

        $this->guard->commit($entry, $requestId);
        Cache::forget(self::BALANCE_FLAG_KEY);

        return [
            'request_id' => $requestId,
            'status_url' => $this->queueUrlOrNull($response->json('status_url')),
            'response_url' => $this->queueUrlOrNull($response->json('response_url')),
            'cost_usd' => (float) $entry->cost_usd,
        ];
    }

    /**
     * Poll a queued request (fallback when the webhook cannot reach us, e.g. local dev;
     * media:sweep for a queued key / pose image whose webhook got lost — 2026-10-28).
     * No spend: status reads are free.
     *
     * @return array{state: 'pending'|'completed'|'failed', body: array<string, mixed>, error: string|null}
     */
    public function poll(string $statusUrl, string $responseUrl): array
    {
        if (! $this->isEnabled() || $this->queueUrlOrNull($statusUrl) === null || $this->queueUrlOrNull($responseUrl) === null) {
            return ['state' => 'failed', 'body' => [], 'error' => 'Polling not possible (disabled or untrusted URL).'];
        }

        try {
            $status = $this->http()->timeout(20)->get($statusUrl);

            if (! $status->successful()) {
                return ['state' => 'pending', 'body' => [], 'error' => 'status HTTP '.$status->status()];
            }

            if ($status->json('status') !== 'COMPLETED') {
                return ['state' => 'pending', 'body' => [], 'error' => null];
            }

            $result = $this->http()->timeout(30)->get($responseUrl);
        } catch (Throwable $e) {
            return ['state' => 'pending', 'body' => [], 'error' => $e->getMessage()];
        }

        // A transient gateway error on the result read is not a verdict on the request (fix 2026-10-28,
        // QA #433: only 502 / 503 / 504 — any other 5xx is fal's answer and stays `failed`).
        if (in_array($result->status(), self::TRANSIENT_RESULT_STATUSES, true)) {
            return ['state' => 'pending', 'body' => [], 'error' => 'result HTTP '.$result->status()];
        }

        if (! $result->successful()) {
            // Fix 2026-11-02: keep fal's error TYPE (e.g. `no_media_generated`) — the retry picks
            // its next strategy from it (ActivityClipRetryService).
            return ['state' => 'failed', 'body' => [], 'error' => self::describeError($result->json('detail'), 'result HTTP '.$result->status())];
        }

        $body = $result->json();

        return ['state' => 'completed', 'body' => is_array($body) ? $body : [], 'error' => null];
    }

    /**
     * A short, safe text of a fal error answer (fix 2026-11-02 — the stored »Unexpected status
     * code: 422« lost why fal refused): `fal.ai <type>: <msg>` from fal's validation-style
     * `detail` (a string, or a list of {loc, msg, type}), else $fallback. URLs are removed (no
     * signed / media URL in `pet_media.error`), at most 300 characters.
     */
    public static function describeError(mixed $detail, string $fallback): string
    {
        $text = $fallback;

        if (is_string($detail) && trim($detail) !== '') {
            $text = trim($detail);
        } elseif (is_array($detail)) {
            $first = array_is_list($detail) ? ($detail[0] ?? null) : $detail;
            if (is_array($first)) {
                $type = is_string($first['type'] ?? null) ? $first['type'] : null;
                $msg = is_string($first['msg'] ?? null) ? $first['msg'] : null;
                if ($type !== null || $msg !== null) {
                    $text = 'fal.ai '.trim(($type ?? 'error').': '.($msg ?? ''), ': ').' ('.$fallback.')';
                }
            }
        }

        $text = (string) preg_replace('~https?://\S+~i', '[url]', $text);

        return mb_substr($text, 0, 300);
    }

    /**
     * The queue status / result URLs of a request, rebuilt from the model endpoint and the
     * request id — the shape fal returns on submit: only the app id (`owner/app`, without a
     * subpath such as `/edit`) + `/requests/{id}` (+ `/status`). Used when a dead worker's
     * accepted request is adopted from the ledger (fix 2026-10-28), so media:sweep can poll it.
     *
     * @return array{status_url: string|null, response_url: string|null}
     */
    public static function queueUrlsFor(string $endpoint, string $requestId): array
    {
        $parts = explode('/', trim($endpoint, '/'));

        if (count($parts) < 2 || preg_match('/^[A-Za-z0-9._-]+$/', $requestId) !== 1) {
            return ['status_url' => null, 'response_url' => null];
        }

        $base = self::QUEUE_BASE_URL.'/'.$parts[0].'/'.$parts[1].'/requests/'.$requestId;

        return ['status_url' => $base.'/status', 'response_url' => $base];
    }

    /**
     * cURL errors that happen before a single byte of the request reached fal:
     * proxy / DNS resolution, TCP connect, TLS handshake / certificate.
     */
    private const NOT_SENT_CURL_ERRORS = [5, 6, 7, 35, 51, 58, 60];

    /**
     * True only when we are sure fal never received the request. A timeout or a
     * reset after sending (cURL 28 "Operation timed out", 52, 56, …) may still
     * be run and billed by fal, so the cost must keep counting.
     */
    public static function failedBeforeSend(Throwable $e): bool
    {
        $message = $e->getMessage();

        if (preg_match('/cURL error (\d+)/', $message, $m) === 1) {
            $code = (int) $m[1];

            if (in_array($code, self::NOT_SENT_CURL_ERRORS, true)) {
                return true;
            }

            // 28 is both "Resolving / Connection timed out" (not sent) and "Operation timed out" (sent).
            return $code === 28 && preg_match('/(Resolving|Connection) timed out/i', $message) === 1;
        }

        return preg_match('/Could not resolve host|Failed to connect|Connection refused/i', $message) === 1;
    }

    private function transportFailure(Throwable $e, AiSpendLedger $entry, ModelProfile $profile): AiCallException
    {
        if (self::failedBeforeSend($e)) {
            $this->guard->void($entry, AiCallFailure::HttpError);
            Log::error('FalGateway: request did not reach fal.ai', ['profile' => $profile->key, 'error' => $e->getMessage()]);

            return new AiCallException(AiCallFailure::HttpError, 'fal.ai not reachable: '.$e->getMessage());
        }

        // Sent, answer lost: fal may still run (and bill) it — keep the cost.
        $this->guard->commit($entry, null, AiCallFailure::HttpError);
        Log::error('FalGateway: request sent but no answer (timeout / reset) — cost kept', ['profile' => $profile->key, 'error' => $e->getMessage()]);

        return new AiCallException(AiCallFailure::HttpError, 'fal.ai did not answer: '.$e->getMessage(), (float) $entry->cost_usd, true);
    }

    /**
     * fal answers an exhausted balance with 402, or 401/403 and a message such as
     * "User is locked. Reason: Exhausted balance."
     */
    public static function isBalanceError(Response $response): bool
    {
        if ($response->status() === 402) {
            return true;
        }

        if (! in_array($response->status(), [401, 403], true)) {
            return false;
        }

        $body = strtolower($response->body());

        return str_contains($body, 'balance') || str_contains($body, 'exhausted') || str_contains($body, 'locked');
    }

    /**
     * M5-T15: the fal account's credit balance — a free read of
     * GET https://api.fal.ai/v1/account/billing?expand=credits (fal Platform API,
     * docs fal.ai/docs/platform-apis/v1/account/billing, checked 2026-10-22).
     * Needs a key with the `billing:usage:read` scope (presets BILLING / READONLY /
     * FULL): FAL_AI_BILLING_KEY if set, else FAL_AI_API_KEY. Never inside a
     * transaction; reserves nothing (no model call, no cost).
     *
     * @return array{status: 'ok'|'no_access'|'disabled'|'error', balance_usd: float|null, currency: string|null, error: string|null}
     */
    public function accountBalance(): array
    {
        if (DB::transactionLevel() > (int) config('media.ambient_transaction_level', 0)) {
            throw new LogicException('FalGateway must not be called inside a database transaction — dispatch a queued job after commit.');
        }

        $key = config('services.fal_ai.billing_key') ?: config('services.fal_ai.key');
        if (! filled($key)) {
            return ['status' => 'disabled', 'balance_usd' => null, 'currency' => null, 'error' => null];
        }

        try {
            $response = Http::withHeaders(['Authorization' => 'Key '.$key])
                ->acceptJson()
                ->timeout(15)
                ->get(self::PLATFORM_BASE_URL.'/v1/account/billing', ['expand' => 'credits']);
        } catch (Throwable $e) {
            return ['status' => 'error', 'balance_usd' => null, 'currency' => null, 'error' => mb_substr($e->getMessage(), 0, 200)];
        }

        if (in_array($response->status(), [401, 403], true)) {
            return ['status' => 'no_access', 'balance_usd' => null, 'currency' => null, 'error' => 'HTTP '.$response->status()];
        }

        $balance = $response->json('credits.current_balance');
        if (! $response->successful() || ! is_numeric($balance)) {
            return ['status' => 'error', 'balance_usd' => null, 'currency' => null, 'error' => 'HTTP '.$response->status()];
        }

        $currency = $response->json('credits.currency');

        return ['status' => 'ok', 'balance_usd' => round((float) $balance, 2), 'currency' => is_string($currency) ? $currency : 'USD', 'error' => null];
    }

    public static function balanceExhaustedAt(): ?string
    {
        $value = Cache::get(self::BALANCE_FLAG_KEY);

        return is_string($value) ? $value : null;
    }

    private function assertCallable(ModelProfile $profile): void
    {
        // Rule: no external HTTP inside a DB transaction (PR #22 review). Tests run inside
        // RefreshDatabase's transaction, which TestCase records as the ambient level.
        if (DB::transactionLevel() > (int) config('media.ambient_transaction_level', 0)) {
            throw new LogicException('FalGateway must not be called inside a database transaction — dispatch a queued job after commit.');
        }

        if (! $this->isEnabled() || ! $profile->enabled) {
            throw new AiCallException(AiCallFailure::Disabled);
        }
    }

    /**
     * @throws AiCallException
     */
    private function throwIfFailed(Response $response, ModelProfile $profile, AiSpendLedger $entry): void
    {
        if ($response->successful()) {
            return;
        }

        if (self::isBalanceError($response)) {
            $this->guard->void($entry, AiCallFailure::FalBalance);
            Cache::put(self::BALANCE_FLAG_KEY, now()->toIso8601String(), now()->addDay());

            if (Cache::add(self::BALANCE_LOG_KEY, true, now()->addHour())) {
                Log::critical('FalGateway: fal.ai balance exhausted — AI media paused until top-up', [
                    'profile' => $profile->key,
                    'status' => $response->status(),
                ]);
            }

            throw new AiCallException(AiCallFailure::FalBalance);
        }

        $this->guard->void($entry, AiCallFailure::HttpError);
        Log::error('FalGateway: fal.ai answered with an error', ['profile' => $profile->key, 'status' => $response->status()]);

        throw new AiCallException(AiCallFailure::HttpError, 'fal.ai HTTP '.$response->status());
    }

    private function queueUrlOrNull(mixed $url): ?string
    {
        if (! is_string($url) || $url === '') {
            return null;
        }

        $parts = parse_url($url);

        return ($parts !== false && ($parts['scheme'] ?? '') === 'https' && ($parts['host'] ?? '') === 'queue.fal.run' && ! isset($parts['user']) && ! isset($parts['port']))
            ? $url
            : null;
    }

    private function http(): PendingRequest
    {
        return Http::withHeaders([
            'Authorization' => 'Key '.config('services.fal_ai.key'),
        ])->acceptJson()->asJson()->timeout(120);
    }
}
