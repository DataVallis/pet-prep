<?php

use App\Enums\AuthCodePurpose;
use App\Enums\UserRole;
use App\Jobs\SendShopAlert;
use App\Models\AuthCode;
use App\Models\OutboundEmail;
use App\Models\User;
use App\Services\Auth\AuthEmailComposer;
use App\Services\Auth\PasswordLoginGuard;
use App\Services\Mail\OutboundEmailSender;
use App\Support\CompanyLine;
use Illuminate\Mail\SentMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;
use Symfony\Component\Mailer\Exception\TransportException;

use function Pest\Laravel\postJson;

/*
| M2-10b — e-mail verification + forgotten password with 6-digit e-mail codes.
| The code is never stored in plain text: auth_codes keeps an HMAC, the e-mail row keeps the
| HTML with a placeholder and the code only in the encrypted `secret` until it is sent.
*/

beforeEach(function () {
    Http::preventStrayRequests();
    config(['mail.default' => 'array']);
    test()->withServerVariables(['REMOTE_ADDR' => '198.51.100.'.random_int(1, 250)]);
});

afterEach(function () {
    Carbon::setTestNow();
});

/** @return list<SentMessage> */
function aeSent(): array
{
    return app('mailer')->getSymfonyTransport()->messages()->all();
}

/** Sends the queue and returns the code from the last e-mail's text body. */
function aeSendAndReadCode(): string
{
    app(OutboundEmailSender::class)->run();
    $sent = aeSent();
    expect($sent)->not->toBeEmpty();
    $text = (string) end($sent)->getOriginalMessage()->getTextBody();
    preg_match('/\b(\d{6})\b/', $text, $m);
    expect($m)->toHaveKey(1);

    return $m[1];
}

function aeParent(array $attrs = []): User
{
    return User::factory()->create(array_merge([
        'role' => UserRole::Parent,
        'email' => 'mama@example.com',
        'password' => 'Staro-geslo-123',
        'email_verified_at' => null,
    ], $attrs));
}

function aeRegister(string $email = 'nova@example.com', array $headers = []): TestResponse
{
    return test()->withHeaders($headers + ['X-PetPrep-Features' => 'training, email_codes'])->postJson('/api/register', [
        'name' => 'Ana',
        'email' => $email,
        'password' => 'Varno-geslo-2026',
        'password_confirmation' => 'Varno-geslo-2026',
        'accept_terms' => true,
    ]);
}

// ── Existing accounts ───────────────────────────────────────────────────────

it('the migration counts every existing account with an e-mail as confirmed (nobody is locked out)', function () {
    $old = aeParent(['email' => 'old@example.com']);
    $child = User::factory()->create(['role' => UserRole::Child, 'email' => null, 'password' => null, 'email_verified_at' => null]);
    DB::table('users')->where('id', $old->id)->update(['email_verified_at' => null]);

    $migration = require database_path('migrations/2027_05_22_120000_email_verification_and_password_reset.php');
    $migration->down();
    $migration->up();

    expect($old->fresh()->email_verified_at)->not->toBeNull()
        ->and($child->fresh()->email_verified_at)->toBeNull();
});

// ── E-mail verification ─────────────────────────────────────────────────────

it('sign-up queues a confirmation code e-mail in the phone\'s language; the code is never stored in plain text', function () {
    $response = aeRegister('nova@example.com', ['Accept-Language' => 'de-DE,de;q=0.9'])->assertCreated();
    expect($response->json('user.email_verified'))->toBeFalse();

    $email = OutboundEmail::sole();
    $raw = DB::table('outbound_emails')->where('id', $email->id)->first();
    expect($email->kind)->toBe('email_verification')
        ->and($email->locale)->toBe('de')
        ->and($email->to_address)->toBe('nova@example.com')
        ->and($email->html)->toContain(AuthEmailComposer::CODE_TOKEN)
        ->and($email->secret)->toMatch('/^\d{6}$/')
        ->and($raw->secret)->not->toContain($email->secret) // encrypted at rest
        ->and($email->html)->not->toContain($email->secret);
    $row = AuthCode::sole();
    expect($row->code_hash)->not->toContain($email->secret);

    $code = aeSendAndReadCode();
    $message = aeSent()[0]->getOriginalMessage();
    expect($message->getSubject())->toBe('Bestätigen Sie Ihre E-Mail-Adresse')
        ->and($message->getFrom()[0]->getName())->toBe('PetPrep')
        ->and($message->getHtmlBody())->toContain($code)
        ->and($email->fresh()->status)->toBe('sent')
        ->and($email->fresh()->secret)->toBeNull(); // wiped once sent
});

it('a sign-up from an older build (no `email_codes`) sends no code — it has nowhere to type it', function () {
    test()->withHeaders(['X-PetPrep-Features' => 'training,care_tasks'])->postJson('/api/register', [
        'name' => 'Ana',
        'email' => 'stara@example.com',
        'password' => 'Varno-geslo-2026',
        'password_confirmation' => 'Varno-geslo-2026',
        'accept_terms' => true,
    ])->assertCreated()->assertJsonPath('user.email_verified', false);
    expect(OutboundEmail::count())->toBe(0);
});

it('the parent confirms the e-mail with the code; GET /api/user shows it', function () {
    $response = aeRegister()->assertCreated();
    $token = $response->json('token');
    $code = aeSendAndReadCode();

    $this->withToken($token)->postJson('/api/parent/email/verify', ['code' => $code === '000000' ? '111111' : '000000'])
        ->assertStatus(422)->assertJsonPath('codes.code', 'code_invalid');
    $this->withToken($token)->postJson('/api/parent/email/verify', ['code' => substr($code, 0, 3).' '.substr($code, 3)])
        ->assertOk()->assertJsonPath('email_verified', true);
    app('auth')->forgetGuards();
    $this->withToken($token)->getJson('/api/user')->assertOk()->assertJsonPath('email_verified', true);
    // A used code can't be used again; it simply stays verified.
    $this->withToken($token)->postJson('/api/parent/email/verify', ['code' => $code])->assertOk();
});

it('five wrong tries kill the code (code_expired); a resend waits a minute and then works', function () {
    $parent = aeParent();
    $this->actingAs($parent, 'sanctum');
    $this->postJson('/api/parent/email/verification')->assertStatus(202)->assertJsonPath('status', 'sent');
    $this->postJson('/api/parent/email/verification')->assertStatus(429)->assertJsonPath('status', 'too_soon')->assertHeader('Retry-After');
    $code = aeSendAndReadCode();
    $wrong = $code === '123456' ? '654321' : '123456';
    foreach (range(1, 4) as $_) {
        $this->postJson('/api/parent/email/verify', ['code' => $wrong])->assertJsonPath('codes.code', 'code_invalid');
    }
    $this->postJson('/api/parent/email/verify', ['code' => $wrong])->assertJsonPath('codes.code', 'code_expired');
    $this->postJson('/api/parent/email/verify', ['code' => $code])->assertStatus(422)->assertJsonPath('codes.code', 'code_expired');

    $this->travel(61)->seconds();
    $this->postJson('/api/parent/email/verification')->assertStatus(202);
    $fresh = aeSendAndReadCode();
    $this->postJson('/api/parent/email/verify', ['code' => $fresh])->assertOk();
    expect($parent->fresh()->email_verified_at)->not->toBeNull();
});

it('an e-mail whose code was replaced or expired is cancelled instead of sent', function () {
    $parent = aeParent();
    $this->actingAs($parent, 'sanctum');
    $this->postJson('/api/parent/email/verification')->assertStatus(202);
    $this->travel(61)->seconds();
    $this->postJson('/api/parent/email/verification')->assertStatus(202);

    app(OutboundEmailSender::class)->run();
    $rows = OutboundEmail::orderBy('id')->get();
    expect($rows[0]->status)->toBe('cancelled')->and($rows[0]->secret)->toBeNull()
        ->and($rows[1]->status)->toBe('sent')
        ->and(aeSent())->toHaveCount(1);
});

it('a refused sign-up code e-mail alerts as an account e-mail, not as a buyer\'s order e-mail', function () {
    // Production 2026-12-19: a new parent's address was refused (550); the alert said »e-mail to a buyer … correct the address on the order«.
    aeRegister('nova@example.com')->assertCreated();
    Queue::fake([SendShopAlert::class]);
    Mail::shouldReceive('html')->once()->andThrow(new TransportException('Expected response code "250" but got code "550", with message "550 5.1.1 User unknown".'));

    expect(app(OutboundEmailSender::class)->run())->toBe(['sent' => 0, 'retry' => 0, 'failed' => 1]);
    $email = OutboundEmail::sole();
    expect($email->status)->toBe('failed')->and($email->secret)->toBeNull();
    Queue::assertPushed(SendShopAlert::class, fn (SendShopAlert $j) => $j->reason === SendShopAlert::REASON_ACCOUNT_EMAIL_FAILED
        && $j->orderId === null && $j->emailId === $email->id && $j->ref === 'email_verification');
    expect(__('admin.shop.discord.account_email_failed.body'))->not->toContain('buyer')
        ->and(trans('admin.shop.discord.account_email_failed.title', [], 'sl'))->toBe('E-pošte za račun ni bilo mogoče poslati');
});

it('an already confirmed account (and Google / Apple accounts) need nothing', function () {
    $parent = aeParent(['email_verified_at' => now()]);
    $this->actingAs($parent, 'sanctum')->postJson('/api/parent/email/verification')->assertOk()->assertJsonPath('status', 'already_verified');
    expect(OutboundEmail::count())->toBe(0);
});

it('a child token cannot use the verification endpoints', function () {
    $child = User::factory()->create(['role' => UserRole::Child, 'email' => null, 'password' => null]);
    $this->actingAs($child, 'sanctum')->postJson('/api/parent/email/verification')->assertForbidden();
});

// ── Forgotten password ──────────────────────────────────────────────────────

it('forgot: always the same 202; only a parent with a password gets a code', function () {
    aeParent(['email' => 'mama@example.com']);
    aeParent(['email' => 'google@example.com', 'password' => null]);
    aeParent(['email' => 'admin@example.com', 'is_superadmin' => true]);

    foreach (['mama@example.com', 'nobody@example.com', 'google@example.com', 'admin@example.com'] as $email) {
        postJson('/api/password/forgot', ['email' => $email])->assertStatus(202)->assertExactJson(['status' => 'requested']);
    }
    expect(OutboundEmail::pluck('to_address')->all())->toBe(['mama@example.com'])
        ->and(OutboundEmail::sole()->kind)->toBe('password_reset');

    postJson('/api/password/forgot', ['email' => 'not-an-email'])->assertStatus(422)->assertJsonPath('codes.email', 'email_invalid');
});

it('reset: the code sets the new password, signs out every session, clears the lockout and confirms the e-mail', function () {
    $parent = aeParent(['email' => 'mama@example.com']);
    $old = $parent->createToken('phone')->plainTextToken;
    $guard = app(PasswordLoginGuard::class);
    foreach (range(1, 5) as $_) {
        $guard->recordFailure('mama@example.com');
    }

    test()->withHeaders(['Accept-Language' => 'sl'])->postJson('/api/password/forgot', ['email' => 'MAMA@example.com '])->assertStatus(202);
    $code = aeSendAndReadCode();
    expect(aeSent()[0]->getOriginalMessage()->getSubject())->toBe('Ponastavitev gesla za PetPrep');

    postJson('/api/password/reset', ['email' => 'mama@example.com', 'code' => $code, 'password' => 'kratko', 'password_confirmation' => 'kratko'])
        ->assertStatus(422)->assertJsonPath('codes.password', 'password_weak');
    postJson('/api/password/reset', ['email' => 'mama@example.com', 'code' => $code, 'password' => 'Novo-geslo-2026', 'password_confirmation' => 'Novo-geslo-2027'])
        ->assertStatus(422)->assertJsonPath('codes.password', 'password_mismatch');
    postJson('/api/password/reset', ['email' => 'mama@example.com', 'code' => $code, 'password' => 'Novo-geslo-2026', 'password_confirmation' => 'Novo-geslo-2026'])
        ->assertOk()->assertExactJson(['status' => 'password_reset']);

    $parent->refresh();
    expect(Hash::check('Novo-geslo-2026', $parent->password))->toBeTrue()
        ->and($parent->tokens()->count())->toBe(0)
        ->and($parent->email_verified_at)->not->toBeNull()
        ->and(RateLimiter::tooManyAttempts(PasswordLoginGuard::key('mama@example.com'), 5))->toBeFalse();
    app('auth')->forgetGuards();
    $this->withToken($old)->getJson('/api/user')->assertUnauthorized();
    postJson('/api/login', ['email' => 'mama@example.com', 'password' => 'Novo-geslo-2026'])->assertOk();

    // The code is used up.
    postJson('/api/password/reset', ['email' => 'mama@example.com', 'code' => $code, 'password' => 'Drugo-geslo-2026', 'password_confirmation' => 'Drugo-geslo-2026'])
        ->assertStatus(422)->assertJsonPath('codes.code', 'code_invalid');
});

it('reset: wrong, expired and unknown all answer code_invalid; 5 wrong tries kill the code', function () {
    $parent = aeParent(['email' => 'mama@example.com']);
    postJson('/api/password/forgot', ['email' => 'mama@example.com'])->assertStatus(202);
    $code = aeSendAndReadCode();
    $wrong = $code === '123456' ? '654321' : '123456';
    $body = fn (string $email, string $c) => ['email' => $email, 'code' => $c, 'password' => 'Novo-geslo-2026', 'password_confirmation' => 'Novo-geslo-2026'];

    postJson('/api/password/reset', $body('nobody@example.com', $code))->assertStatus(422)->assertJsonPath('codes.code', 'code_invalid');
    foreach (range(1, 5) as $_) {
        postJson('/api/password/reset', $body('mama@example.com', $wrong))->assertStatus(422)->assertJsonPath('codes.code', 'code_invalid');
    }
    postJson('/api/password/reset', $body('mama@example.com', $code))->assertStatus(422)->assertJsonPath('codes.code', 'code_invalid');
    expect(Hash::check('Staro-geslo-123', $parent->fresh()->password))->toBeTrue();
});

it('reset: a code older than 30 minutes no longer works', function () {
    aeParent(['email' => 'mama@example.com']);
    postJson('/api/password/forgot', ['email' => 'mama@example.com'])->assertStatus(202);
    $code = aeSendAndReadCode();
    $this->travel(31)->minutes();
    postJson('/api/password/reset', ['email' => 'mama@example.com', 'code' => $code, 'password' => 'Novo-geslo-2026', 'password_confirmation' => 'Novo-geslo-2026'])
        ->assertStatus(422)->assertJsonPath('codes.code', 'code_invalid');
});

it('forgot: one mailbox gets at most one code a minute and five an hour', function () {
    aeParent(['email' => 'mama@example.com']);
    foreach (range(1, 3) as $_) {
        postJson('/api/password/forgot', ['email' => 'mama@example.com'])->assertStatus(202);
    }
    expect(OutboundEmail::count())->toBe(1);
    foreach (range(1, 6) as $_) {
        $this->travel(61)->seconds();
        test()->withServerVariables(['REMOTE_ADDR' => '203.0.113.'.random_int(1, 250)]);
        postJson('/api/password/forgot', ['email' => 'mama@example.com'])->assertStatus(202);
    }
    expect(OutboundEmail::count())->toBe(5);
});

it('forgot is throttled per IP (5 / min)', function () {
    test()->withServerVariables(['REMOTE_ADDR' => '192.0.2.77']);
    foreach (range(1, 5) as $_) {
        postJson('/api/password/forgot', ['email' => 'x@example.com'])->assertStatus(202);
    }
    postJson('/api/password/forgot', ['email' => 'x@example.com'])->assertStatus(429);
});

it('every account e-mail names the company (PetPrep d.o.o.) in its footer, in all 15 languages', function () {
    $user = User::factory()->parent()->create();
    foreach (AuthEmailComposer::LOCALES as $locale) {
        expect(is_file(lang_path($locale.'/company.php')))->toBeTrue();
        foreach (AuthCodePurpose::cases() as $purpose) {
            $mail = app(AuthEmailComposer::class)->compose($user, $purpose, $locale);
            foreach (['html', 'text'] as $part) {
                expect($mail[$part])->toContain('PetPrep d.o.o., Cesta k Tamu 12, 2000 Maribor')
                    ->toContain('7645902000')->toContain('72832231');
            }
        }
    }
    expect(CompanyLine::for('sl'))->toBe('PetPrep d.o.o., Cesta k Tamu 12, 2000 Maribor, Slovenija · matična številka 7645902000 · davčna številka 72832231');
});

it('e-mail texts exist with the same keys in all 15 languages', function () {
    $keys = array_keys(require lang_path('en/auth_mail.php'));
    foreach (AuthEmailComposer::LOCALES as $locale) {
        $file = lang_path($locale.'/auth_mail.php');
        expect(is_file($file))->toBeTrue()
            ->and(array_keys(require $file))->toBe($keys);
    }
    expect(AuthEmailComposer::localeFrom('pl-PL,pl;q=0.9,en;q=0.5'))->toBe('pl')
        ->and(AuthEmailComposer::localeFrom('ja'))->toBe('en')
        ->and(AuthEmailComposer::localeFrom(null))->toBe('en');
});
