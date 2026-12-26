<?php

namespace App\Services\Analytics;

use App\Services\Auth\RsaJwt;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Read-only client of the Google Analytics Data API v1beta (GA4 of petprep.si),
 * used by the admin MCP tools (M5-13, David 2026-12-26). Signs in as a Google
 * service account that has only the Viewer role on the property: an RS256 JWT
 * is exchanged for a one-hour access token with the `analytics.readonly` scope.
 *
 * The key is a secret: it is read from config (env GOOGLE_ANALYTICS_CREDENTIALS,
 * base64 of the JSON key file), never logged, never put into an exception message.
 */
class GoogleAnalyticsClient
{
    public const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    public const API_URL = 'https://analyticsdata.googleapis.com/v1beta';

    public const SCOPE = 'https://www.googleapis.com/auth/analytics.readonly';

    /** Google's tokens live 60 minutes; ours are renewed a little earlier. */
    private const TOKEN_CACHE_SECONDS = 3000;

    private const TIMEOUT_SECONDS = 20;

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     *
     * @throws GoogleAnalyticsException
     */
    public function runReport(array $body): array
    {
        return $this->call('runReport', $body);
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     *
     * @throws GoogleAnalyticsException
     */
    public function runRealtimeReport(array $body): array
    {
        return $this->call('runRealtimeReport', $body);
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    private function call(string $method, array $body): array
    {
        $property = trim((string) config('services.google_analytics.property_id'));
        $credentials = $this->credentials();
        if ($credentials === null || preg_match('/^\d+$/', $property) !== 1) {
            throw new GoogleAnalyticsException('Google Analytics is not configured on the server: set GOOGLE_ANALYTICS_PROPERTY_ID and GOOGLE_ANALYTICS_CREDENTIALS (docs/engineering/ADMIN_MCP.md, »Google Analytics«).');
        }

        $token = $this->accessToken($credentials);

        try {
            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout(self::TIMEOUT_SECONDS)
                ->post(self::API_URL."/properties/{$property}:{$method}", $body);
        } catch (ConnectionException) {
            throw new GoogleAnalyticsException('Google Analytics did not answer. Try again in a minute.');
        }

        if (! $response->successful()) {
            if ($response->status() === 401) {
                Cache::forget($this->cacheKey($credentials));
            }
            throw new GoogleAnalyticsException('Google Analytics refused the request ('.$response->status().'): '.$this->errorText($response));
        }

        return (array) $response->json();
    }

    /** @param  array{client_email: string, private_key: string}  $credentials */
    private function accessToken(array $credentials): string
    {
        $cacheKey = $this->cacheKey($credentials);
        $cached = Cache::get($cacheKey);
        if (is_string($cached)) {
            return decrypt($cached);
        }

        try {
            $response = Http::asForm()->acceptJson()->timeout(self::TIMEOUT_SECONDS)->post(self::TOKEN_URL, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $this->assertion($credentials),
            ]);
        } catch (ConnectionException) {
            throw new GoogleAnalyticsException('Google sign-in did not answer. Try again in a minute.');
        }

        $token = $response->json('access_token');
        if (! $response->successful() || ! is_string($token) || $token === '') {
            throw new GoogleAnalyticsException('Google refused the service account ('.$response->status().'). Check that its key still exists.');
        }

        Cache::put($cacheKey, encrypt($token), self::TOKEN_CACHE_SECONDS);

        return $token;
    }

    /** @param  array{client_email: string, private_key: string}  $credentials */
    private function assertion(array $credentials): string
    {
        $now = now()->getTimestamp();
        $input = RsaJwt::base64UrlEncode((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT']))
            .'.'.RsaJwt::base64UrlEncode((string) json_encode([
                'iss' => $credentials['client_email'],
                'scope' => self::SCOPE,
                'aud' => self::TOKEN_URL,
                'iat' => $now,
                'exp' => $now + 3600,
            ], JSON_UNESCAPED_SLASHES));

        $key = openssl_pkey_get_private($credentials['private_key']);
        if ($key === false || ! openssl_sign($input, $signature, $key, OPENSSL_ALGO_SHA256)) {
            throw new GoogleAnalyticsException('The private key in GOOGLE_ANALYTICS_CREDENTIALS cannot be used.');
        }

        return $input.'.'.RsaJwt::base64UrlEncode($signature);
    }

    /** @return array{client_email: string, private_key: string}|null */
    private function credentials(): ?array
    {
        $json = base64_decode(trim((string) config('services.google_analytics.credentials')), true);
        $data = $json === false ? null : json_decode($json, true);
        if (! is_array($data) || ! is_string($data['client_email'] ?? null) || ! is_string($data['private_key'] ?? null)) {
            return null;
        }

        return ['client_email' => $data['client_email'], 'private_key' => $data['private_key']];
    }

    /** @param  array{client_email: string, private_key: string}  $credentials */
    private function cacheKey(array $credentials): string
    {
        return 'google-analytics:token:'.hash('sha256', $credentials['client_email'].$credentials['private_key']);
    }

    private function errorText(Response $response): string
    {
        $message = $response->json('error.message');

        return is_string($message) ? mb_substr($message, 0, 400) : 'no reason given';
    }
}
