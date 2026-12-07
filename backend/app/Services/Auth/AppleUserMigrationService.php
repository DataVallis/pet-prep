<?php

namespace App\Services\Auth;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Sign in with Apple user migration for an app transfer to another developer team
 * (docs/engineering/IOS_APP_TRANSFER.md A4 / C3; Apple TN3159).
 *
 * Both halves use the team-wide access token (`grant_type=client_credentials`,
 * `scope=user.migration`) and `POST /auth/usermigrationinfo`, signed with the
 * client secret of the team the server is configured for (APPLE_TEAM_ID /
 * APPLE_KEY_ID / APPLE_SIGN_IN_PRIVATE_KEY):
 *  - before the transfer (old team): `sub` + `target` team → `transfer_sub`;
 *  - after the transfer (new team): `transfer_sub` → the new team's `sub` (+ e-mail).
 *
 * Never logs or puts identifiers, tokens or the secret into exception messages —
 * only Apple's fixed error code and the HTTP status.
 */
class AppleUserMigrationService
{
    public const HTTP_TIMEOUT_SECONDS = 15;

    private ?string $accessToken = null;

    public function __construct(private readonly AppleClientSecret $secrets) {}

    public function isConfigured(): bool
    {
        return $this->secrets->isConfigured();
    }

    /** The configured (signing) team id. */
    public function teamId(): string
    {
        return trim((string) config('services.apple.team_id', ''));
    }

    /** The App ID the migration runs for (APPLE_CLIENT_ID override, else the bundle id). */
    public function clientId(): string
    {
        return $this->secrets->clientId();
    }

    /**
     * Old team: the recipient team's transfer identifier of one user.
     *
     * @throws AppleMigrationException
     */
    public function transferSubFor(string $subject, string $targetTeamId): string
    {
        $response = $this->call(['sub' => $subject, 'target' => $targetTeamId]);
        $transferSub = $response->json('transfer_sub');
        if (! is_string($transferSub) || $transferSub === '' || strlen($transferSub) > 255) {
            throw new AppleMigrationException('no_transfer_sub', $response->status());
        }

        return $transferSub;
    }

    /**
     * New team: the team-scoped identity behind a transfer identifier.
     *
     * @return array{sub: string, email: ?string, is_private_email: bool}
     *
     * @throws AppleMigrationException
     */
    public function exchange(string $transferSub): array
    {
        $response = $this->call(['transfer_sub' => $transferSub]);
        $sub = $response->json('sub');
        if (! is_string($sub) || $sub === '' || strlen($sub) > 255) {
            throw new AppleMigrationException('no_sub', $response->status());
        }
        $email = $response->json('email');
        $email = is_string($email) && filter_var(trim($email), FILTER_VALIDATE_EMAIL) !== false && strlen($email) <= 255
            ? mb_strtolower(trim($email)) : null;
        $private = $response->json('is_private_email');

        return ['sub' => $sub, 'email' => $email, 'is_private_email' => $private === true || $private === 'true'];
    }

    /**
     * @param  array<string, string>  $form
     *
     * @throws AppleMigrationException
     */
    private function call(array $form): Response
    {
        $send = fn (): Response => $this->post((string) config('services.apple.user_migration_url'), $form + [
            'client_id' => $this->clientId(),
            'client_secret' => $this->clientSecret(),
        ], $this->accessToken());
        $response = $send();
        if ($response->status() === 401) {
            // The team access token (1 h) may have expired during a long run: fetch a new one once.
            $this->accessToken = null;
            $response = $send();
        }
        if (! $response->successful()) {
            $error = AppleRevocationClient::appleError($response);

            // Wrong key / team / client id: every further call would fail the same way.
            throw new AppleMigrationException($error, $response->status(),
                fatal: in_array($error, ['invalid_client', 'unauthorized_client'], true) || $response->status() === 401);
        }

        return $response;
    }

    /**
     * One team-wide `user.migration` access token per run (valid 1 h).
     *
     * @throws AppleMigrationException
     */
    private function accessToken(): string
    {
        if ($this->accessToken !== null) {
            return $this->accessToken;
        }
        $response = $this->post((string) config('services.apple.token_url'), [
            'grant_type' => 'client_credentials',
            'scope' => 'user.migration',
            'client_id' => $this->clientId(),
            'client_secret' => $this->clientSecret(),
        ]);
        $token = $response->successful() ? $response->json('access_token') : null;
        if (! is_string($token) || $token === '') {
            throw new AppleMigrationException('access_token: '.AppleRevocationClient::appleError($response), $response->status(), fatal: true);
        }

        return $this->accessToken = $token;
    }

    /**
     * A fresh client secret per call — it lives only 5 minutes (AppleClientSecret::TTL_SECONDS).
     *
     * @throws AppleMigrationException
     */
    private function clientSecret(): string
    {
        try {
            return $this->secrets->make($this->clientId());
        } catch (RuntimeException) {
            throw new AppleMigrationException('key_not_configured', 0, fatal: true);
        }
    }

    /**
     * @param  array<string, string>  $form
     *
     * @throws AppleMigrationException
     */
    private function post(string $url, array $form, ?string $bearer = null): Response
    {
        try {
            $request = Http::asForm()->acceptJson()
                ->timeout(self::HTTP_TIMEOUT_SECONDS)
                ->connectTimeout(self::HTTP_TIMEOUT_SECONDS)
                ->retry(3, 1000, fn ($e) => $e instanceof ConnectionException
                    || ($e instanceof RequestException && AppleRevocationClient::isTransient($e->response)), throw: false);
            if ($bearer !== null) {
                $request = $request->withToken($bearer);
            }

            return $request->post($url, $form);
        } catch (ConnectionException) {
            throw new AppleMigrationException('connection', 0);
        }
    }
}
