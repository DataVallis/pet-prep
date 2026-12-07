<?php

use App\Enums\SocialProvider;
use App\Models\User;
use App\Models\UserSocialAccount;
use App\Services\AccountDeletionService;
use App\Services\Auth\RsaJwt;
use App\Services\Auth\SocialTokenVerifier;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;

use function Pest\Laravel\artisan;
use function Pest\Laravel\postJson;

/*
| iOS app transfer to another Apple developer team (docs/engineering/IOS_APP_TRANSFER.md A4 / C3):
| apple:transfer-prepare (old team: sub → transfer_sub), apple:transfer-complete (new team:
| transfer_sub → new sub) and sign-in with a token that carries the `transfer_sub` claim.
| Keys are generated at runtime; no real network.
*/

const AAT_JWKS = 'https://appleid.apple.com/auth/keys';
const AAT_TOKEN_URL = 'https://appleid.apple.com/auth/token';
const AAT_MIGRATION_URL = 'https://appleid.apple.com/auth/usermigrationinfo';
const AAT_OLD_TEAM = '4345XU4MU8';
const AAT_NEW_TEAM = 'NEWTEAM123';
const AAT_NONCE = 'raw-nonce-transfer';

function aatRsa(): OpenSSLAsymmetricKey
{
    static $key;

    return $key ??= openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
}

function aatConfigureKey(string $team): void
{
    static $pem;
    if ($pem === null) {
        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
        openssl_pkey_export($key, $pem);
    }
    config(['services.apple.private_key' => base64_encode($pem), 'services.apple.team_id' => $team, 'services.apple.key_id' => 'KEY1234567']);
}

/** @param  array<string, mixed>  $stubs */
function aatFake(array $stubs = []): void
{
    $rsa = openssl_pkey_get_details(aatRsa())['rsa'];
    Http::swap(new HttpFactory);
    Http::preventStrayRequests();
    Http::fake(array_merge([
        AAT_JWKS => Http::response(['keys' => [['kty' => 'RSA', 'alg' => 'RS256', 'use' => 'sig', 'kid' => 'aat-kid',
            'n' => RsaJwt::base64UrlEncode($rsa['n']), 'e' => RsaJwt::base64UrlEncode($rsa['e'])]]]),
        AAT_TOKEN_URL => Http::response(['access_token' => 'team-access-token', 'token_type' => 'Bearer', 'expires_in' => 3600]),
    ], $stubs));
}

/** @param  array<string, mixed>  $claims */
function aatIdToken(array $claims): string
{
    $now = now()->getTimestamp();
    $payload = array_filter(array_merge(['iss' => 'https://appleid.apple.com', 'aud' => 'com.datavallis.petprep',
        'email' => 'new-relay@privaterelay.appleid.com', 'email_verified' => 'true', 'nonce' => hash('sha256', AAT_NONCE),
        'iat' => $now, 'exp' => $now + 600], $claims), fn ($v) => $v !== null);
    $input = RsaJwt::base64UrlEncode(json_encode(['alg' => 'RS256', 'kid' => 'aat-kid']))
        .'.'.RsaJwt::base64UrlEncode(json_encode($payload));
    openssl_sign($input, $sig, aatRsa(), OPENSSL_ALGO_SHA256);

    return $input.'.'.RsaJwt::base64UrlEncode($sig);
}

function aatSignIn(array $claims, string $ip = '198.51.100.230'): TestResponse
{
    app('auth')->forgetGuards();
    test()->withHeaders(['Authorization' => ''])->withServerVariables(['REMOTE_ADDR' => $ip]);

    return postJson('/api/auth/social', ['provider' => 'apple', 'id_token' => aatIdToken($claims), 'nonce' => AAT_NONCE,
        'timezone' => 'Europe/Ljubljana', 'terms_accepted' => true]);
}

function aatAppleParent(string $sub, array $extra = []): array
{
    $parent = User::factory()->parent()->create(['password' => null]);
    $link = UserSocialAccount::create(['user_id' => $parent->id, 'provider' => 'apple', 'subject' => $sub,
        'email' => 'old-relay@privaterelay.appleid.com']);
    if ($extra !== []) {
        $link->forceFill($extra)->save();
    }

    return [$parent, $link->fresh()];
}

beforeEach(function () {
    config(['services.apple.audiences' => ['com.datavallis.petprep'], 'services.apple.client_id' => null]);
});

describe('apple:transfer-prepare (old team, before the transfer)', function () {
    it('stores a transfer_sub for every Apple identity, signed for the old team, without printing identifiers', function () {
        aatConfigureKey(AAT_OLD_TEAM);
        [, $a] = aatAppleParent('old.sub.a');
        [, $b] = aatAppleParent('old.sub.b');
        $google = UserSocialAccount::create(['user_id' => User::factory()->parent()->create()->id, 'provider' => 'google', 'subject' => 'g-1']);
        aatFake([AAT_MIGRATION_URL => function (HttpRequest $r) {
            return Http::response(['transfer_sub' => 'transfer.'.$r->data()['sub']]);
        }]);

        artisan('apple:transfer-prepare', ['--target-team' => strtolower(AAT_NEW_TEAM)])
            ->expectsOutputToContain('Stored: 2.')
            ->expectsOutputToContain('All Apple identities are ready')
            ->doesntExpectOutputToContain('old.sub.a')
            ->assertSuccessful();

        expect($a->fresh()->transfer_sub)->toBe('transfer.old.sub.a')
            ->and($a->fresh()->transfer_team_id)->toBe(AAT_NEW_TEAM)
            ->and($a->fresh()->subject)->toBe('old.sub.a')
            ->and($b->fresh()->transfer_sub)->toBe('transfer.old.sub.b')
            ->and($google->fresh()->transfer_sub)->toBeNull();

        Http::assertSent(fn (HttpRequest $r) => $r->url() === AAT_TOKEN_URL
            && $r['grant_type'] === 'client_credentials' && $r['scope'] === 'user.migration' && $r['client_id'] === 'com.datavallis.petprep');
        Http::assertSent(fn (HttpRequest $r) => $r->url() === AAT_MIGRATION_URL
            && $r->hasHeader('Authorization', 'Bearer team-access-token')
            && $r['target'] === AAT_NEW_TEAM && $r['client_id'] === 'com.datavallis.petprep'
            && json_decode(RsaJwt::base64UrlDecode(explode('.', $r['client_secret'])[1]), true)['iss'] === AAT_OLD_TEAM);
        Http::assertSentCount(3); // one access token for the whole run + 2 users
    });

    it('is idempotent: a second run fetches nothing', function () {
        aatConfigureKey(AAT_OLD_TEAM);
        aatAppleParent('old.sub.a', ['transfer_sub' => 't-a', 'transfer_team_id' => AAT_NEW_TEAM, 'transfer_sub_fetched_at' => now()]);
        aatFake();

        artisan('apple:transfer-prepare', ['--target-team' => AAT_NEW_TEAM])->assertSuccessful();
        Http::assertNothingSent();
    });

    it('says the transfer can go ahead when nobody uses Sign in with Apple', function () {
        aatFake();
        artisan('apple:transfer-prepare', ['--target-team' => AAT_NEW_TEAM])
            ->expectsOutputToContain('No parent uses Sign in with Apple')
            ->assertSuccessful();
        Http::assertNothingSent();
    });

    it('refuses a malformed target team or the configured team itself', function () {
        aatConfigureKey(AAT_OLD_TEAM);
        artisan('apple:transfer-prepare', ['--target-team' => 'short'])->assertFailed();
        artisan('apple:transfer-prepare', ['--target-team' => AAT_OLD_TEAM])->assertFailed();
    });

    it('--dry-run only counts', function () {
        aatConfigureKey(AAT_OLD_TEAM);
        aatAppleParent('old.sub.a');
        aatFake();
        artisan('apple:transfer-prepare', ['--target-team' => AAT_NEW_TEAM, '--dry-run' => true])
            ->expectsOutputToContain('to fetch for team '.AAT_NEW_TEAM.': 1')
            ->assertSuccessful();
        Http::assertNothingSent();
    });

    it('fails without a configured key and stops on invalid_client', function () {
        [, $a] = aatAppleParent('old.sub.a');
        config(['services.apple.private_key' => null]);
        aatFake();
        artisan('apple:transfer-prepare', ['--target-team' => AAT_NEW_TEAM])->assertFailed();

        aatConfigureKey(AAT_OLD_TEAM);
        aatFake([AAT_TOKEN_URL => Http::response(['error' => 'invalid_client'], 400)]);
        artisan('apple:transfer-prepare', ['--target-team' => AAT_NEW_TEAM])
            ->expectsOutputToContain('invalid_client')
            ->assertFailed();
        expect($a->fresh()->transfer_sub)->toBeNull();
    });

    it('counts a per-user failure, keeps the rest and warns not to transfer yet', function () {
        aatConfigureKey(AAT_OLD_TEAM);
        [, $a] = aatAppleParent('old.sub.a');
        [, $b] = aatAppleParent('old.sub.b');
        aatFake([AAT_MIGRATION_URL => fn (HttpRequest $r) => $r->data()['sub'] === 'old.sub.a'
            ? Http::response(['error' => 'invalid_request'], 400)
            : Http::response(['transfer_sub' => 't-b'])]);

        artisan('apple:transfer-prepare', ['--target-team' => AAT_NEW_TEAM])
            ->expectsOutputToContain('Failed (invalid_request): 1')
            ->expectsOutputToContain('Do not start the transfer yet')
            ->assertFailed();
        expect($a->fresh()->transfer_sub)->toBeNull()->and($b->fresh()->transfer_sub)->toBe('t-b');
    });
});

describe('apple:transfer-complete (new team, after the transfer)', function () {
    it('switches every link to the new team\'s sub and keeps the old one', function () {
        aatConfigureKey(AAT_NEW_TEAM);
        [$parent, $a] = aatAppleParent('old.sub.a', ['transfer_sub' => 't-a', 'transfer_team_id' => AAT_NEW_TEAM]);
        $parent->forceFill(['email' => 'old-relay@privaterelay.appleid.com'])->save();
        aatFake([AAT_MIGRATION_URL => Http::response(['sub' => 'new.sub.a', 'email' => 'New-Relay@privaterelay.appleid.com', 'is_private_email' => true])]);

        artisan('apple:transfer-complete')->expectsOutputToContain('Migrated: 1.')->assertSuccessful();

        $a = $a->fresh();
        expect($a->subject)->toBe('new.sub.a')
            ->and($a->legacy_subject)->toBe('old.sub.a')
            ->and($a->migrated_at)->not->toBeNull()
            ->and($a->email)->toBe('new-relay@privaterelay.appleid.com');
        expect(User::find($a->user_id)->email)->toBe('new-relay@privaterelay.appleid.com');
        Http::assertSent(fn (HttpRequest $r) => $r->url() === AAT_MIGRATION_URL && $r['transfer_sub'] === 't-a'
            && json_decode(RsaJwt::base64UrlDecode(explode('.', $r['client_secret'])[1]), true)['iss'] === AAT_NEW_TEAM);

        aatFake();
        artisan('apple:transfer-complete')->expectsOutputToContain('To migrate: 0')->assertSuccessful();
        Http::assertNothingSent();
    });

    it('refuses to run while the server still signs for the old team', function () {
        aatConfigureKey(AAT_OLD_TEAM);
        [, $a] = aatAppleParent('old.sub.a', ['transfer_sub' => 't-a', 'transfer_team_id' => AAT_NEW_TEAM]);
        aatFake();

        artisan('apple:transfer-complete')->expectsOutputToContain('another team')->assertFailed();
        Http::assertNothingSent();
        expect($a->fresh()->subject)->toBe('old.sub.a');
    });

    it('skips a link whose new sub already belongs to a second account', function () {
        aatConfigureKey(AAT_NEW_TEAM);
        [, $a] = aatAppleParent('old.sub.a', ['transfer_sub' => 't-a', 'transfer_team_id' => AAT_NEW_TEAM]);
        aatAppleParent('new.sub.a');
        aatFake([AAT_MIGRATION_URL => Http::response(['sub' => 'new.sub.a'])]);

        artisan('apple:transfer-complete')->expectsOutputToContain('Skipped 1')->assertSuccessful();
        expect($a->fresh()->subject)->toBe('old.sub.a')->and($a->fresh()->migrated_at)->toBeNull();
    });
});

describe('sign-in after the transfer, before transfer-complete', function () {
    it('finds the parent through the transfer_sub claim and switches the link (no new account)', function () {
        [$parent, $a] = aatAppleParent('old.sub.a', ['transfer_sub' => 't-a', 'transfer_team_id' => AAT_NEW_TEAM]);
        aatFake();

        aatSignIn(['sub' => 'new.sub.a', 'transfer_sub' => 't-a'])
            ->assertOk()
            ->assertJsonPath('user.id', $parent->id);

        expect(User::count())->toBe(1)
            ->and($a->fresh()->subject)->toBe('new.sub.a')
            ->and($a->fresh()->legacy_subject)->toBe('old.sub.a')
            ->and($a->fresh()->migrated_at)->not->toBeNull();

        // Next sign-in: plain match on the new sub.
        aatSignIn(['sub' => 'new.sub.a', 'transfer_sub' => 't-a'], '198.51.100.231')->assertOk()->assertJsonPath('user.id', $parent->id);
    });

    it('ignores a transfer_sub that matches nothing (normal sign-up)', function () {
        aatAppleParent('old.sub.a', ['transfer_sub' => 't-a', 'transfer_team_id' => AAT_NEW_TEAM]);
        aatFake();

        aatSignIn(['sub' => 'someone.else', 'transfer_sub' => 't-other', 'email' => 'other@privaterelay.appleid.com'])->assertOk();
        expect(User::count())->toBe(2);
    });
});

describe('other identity checks after the transfer', function () {
    it('deletion re-auth accepts the transfer_sub match and switches the link first', function () {
        [$parent, $a] = aatAppleParent('old.sub.a', ['transfer_sub' => 't-a', 'transfer_team_id' => AAT_NEW_TEAM]);
        aatFake();

        $identity = app(AccountDeletionService::class)->confirmIdentity($parent, null, SocialProvider::Apple,
            aatIdToken(['sub' => 'new.sub.a', 'transfer_sub' => 't-a']), AAT_NONCE, 'account');

        expect($identity?->subject)->toBe('new.sub.a')->and($a->fresh()->subject)->toBe('new.sub.a');
    });

    it('website sign-in finds the parent through transfer_sub (read only)', function () {
        [$parent, $a] = aatAppleParent('old.sub.a', ['transfer_sub' => 't-a', 'transfer_team_id' => AAT_NEW_TEAM]);
        config(['services.apple.web_audiences' => ['com.datavallis.petprep.web']]);
        aatFake();

        $user = UserSocialAccount::findForIdentity(app(SocialTokenVerifier::class)->verify(SocialProvider::Apple,
            aatIdToken(['sub' => 'new.sub.a', 'transfer_sub' => 't-a', 'aud' => 'com.datavallis.petprep.web']), AAT_NONCE,
            audiences: SocialProvider::Apple->webAudiences(), requireNonce: true))?->user;

        expect($user?->id)->toBe($parent->id)->and($a->fresh()->subject)->toBe('old.sub.a');
    });

    it('fetches a new team access token once when Apple answers 401 mid-run', function () {
        aatConfigureKey(AAT_OLD_TEAM);
        [, $a] = aatAppleParent('old.sub.a');
        $calls = 0;
        aatFake([AAT_MIGRATION_URL => function () use (&$calls) {
            return ++$calls === 1 ? Http::response(['error' => 'invalid_token'], 401) : Http::response(['transfer_sub' => 't-a']);
        }]);

        artisan('apple:transfer-prepare', ['--target-team' => AAT_NEW_TEAM])->expectsOutputToContain('Stored: 1.')->assertSuccessful();
        expect($a->fresh()->transfer_sub)->toBe('t-a');
        Http::assertSentCount(4); // token, 401, token, ok
    });
});
