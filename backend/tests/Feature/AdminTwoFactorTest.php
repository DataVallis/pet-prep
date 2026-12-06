<?php

use App\Http\Controllers\Admin\TwoFactorController;
use App\Models\User;
use App\Services\Auth\TwoFactorService;
use App\Support\Auth\Totp;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

use function Pest\Laravel\actingAs;

/*
| M0-16 (David 2026-12-06): every superadmin needs a second factor for /admin.
*/

beforeEach(fn () => config(['auth.admin_two_factor' => true]));

function tfAdmin(array $attrs = []): User
{
    return User::factory()->create(['role' => 'parent', 'is_superadmin' => true, 'email' => 'boss@example.com'] + $attrs);
}

function tfEnable(User $user): string
{
    $secret = Totp::newSecret();
    $user->forceFill([
        'two_factor_secret' => $secret,
        'two_factor_recovery_codes' => [Hash::make('aaaaa-bbbbb')],
        'two_factor_confirmed_at' => now(),
    ])->save();

    return $secret;
}

it('sends a superadmin without 2FA to the set-up page, then lets them in after a valid code', function () {
    $admin = tfAdmin();
    actingAs($admin);

    $this->get('/admin')->assertRedirect(route('admin.two-factor.setup'));
    $this->get(route('admin.two-factor.setup'))->assertOk()->assertSee('Vklopi dvostopenjsko prijavo')->assertSee('<svg', false);
    $secret = session(TwoFactorService::SESSION_SETUP_SECRET);

    $this->post(route('admin.two-factor.setup.store'), ['code' => '000000'])->assertSessionHasErrors('code');
    expect($admin->fresh()->two_factor_confirmed_at)->toBeNull();

    $this->post(route('admin.two-factor.setup.store'), ['code' => Totp::codeAt($secret, Totp::step(time()))])
        ->assertOk()->assertSee('rezervne kode');

    $fresh = $admin->fresh();
    expect($fresh->two_factor_confirmed_at)->not->toBeNull()
        ->and($fresh->two_factor_secret)->toBe($secret)
        ->and($fresh->two_factor_recovery_codes)->toHaveCount(TwoFactorService::RECOVERY_CODES)
        // stored encrypted, never in plain text
        ->and(DB::table('users')->where('id', $admin->id)->value('two_factor_secret'))->not->toBe($secret)
        ->and($fresh->toArray())->not->toHaveKey('two_factor_secret');

    $this->get('/admin')->assertOk();
});

it('asks an enabled superadmin for a code in every new session; one code works once', function () {
    $admin = tfAdmin();
    $secret = tfEnable($admin);
    actingAs($admin);

    $this->get('/admin/users')->assertRedirect(route('admin.two-factor.challenge'));
    $this->post(route('admin.two-factor.challenge.store'), ['code' => '123456'])->assertSessionHasErrors('code');

    $code = Totp::codeAt($secret, Totp::step(time()));
    $this->post(route('admin.two-factor.challenge.store'), ['code' => $code])->assertRedirect(url('/admin/users'));
    $this->get('/admin/users')->assertOk();

    // A new session (other browser) can't reuse the same code.
    session()->flush();
    actingAs($admin->fresh());
    $this->post(route('admin.two-factor.challenge.store'), ['code' => $code])->assertSessionHasErrors('code');
});

it('accepts a recovery code once', function () {
    $admin = tfAdmin();
    tfEnable($admin);
    actingAs($admin);

    $this->post(route('admin.two-factor.challenge.store'), ['code' => 'AAAAA-BBBBB'])->assertRedirect();
    $this->get('/admin')->assertOk();
    expect($admin->fresh()->two_factor_recovery_codes)->toBe([]);

    session()->flush();
    actingAs($admin->fresh());
    $this->post(route('admin.two-factor.challenge.store'), ['code' => 'aaaaa-bbbbb'])->assertSessionHasErrors('code');
});

it('locks the challenge after 5 wrong codes', function () {
    $admin = tfAdmin();
    $secret = tfEnable($admin);
    actingAs($admin);

    for ($i = 0; $i < 5; $i++) {
        $this->post(route('admin.two-factor.challenge.store'), ['code' => '000000']);
    }
    $this->post(route('admin.two-factor.challenge.store'), ['code' => Totp::codeAt($secret, Totp::step(time()))])
        ->assertSessionHasErrors('code');
    $this->get('/admin')->assertRedirect(route('admin.two-factor.challenge'));
    foreach (TwoFactorService::throttleKeys($admin) as $key) {
        RateLimiter::clear($key);
    }
});

it('caps wrong codes per day — the 5-minute lock running out does not reopen it', function () {
    Log::spy();
    $admin = tfAdmin();
    $secret = tfEnable($admin);
    actingAs($admin);
    [$short, $daily] = TwoFactorService::throttleKeys($admin);

    for ($i = 0; $i < TwoFactorController::MAX_DAILY_FAILURES; $i++) {
        RateLimiter::clear($short); // as if 5 minutes passed after every 5 tries
        $this->post(route('admin.two-factor.challenge.store'), ['code' => '000000']);
    }
    RateLimiter::clear($short);

    $this->post(route('admin.two-factor.challenge.store'), ['code' => Totp::codeAt($secret, Totp::step(time()))])
        ->assertSessionHasErrors('code');
    $this->get('/admin')->assertRedirect(route('admin.two-factor.challenge'));
    Log::shouldHaveReceived('warning')->with('Admin 2FA: wrong code', Mockery::on(fn (array $c) => $c['user_id'] === $admin->id && $c['stage'] === 'challenge'))->atLeast()->once();

    // The console reset unlocks as well (lost phone after a lockout).
    $this->artisan('admin:two-factor-reset', ['email' => 'boss@example.com'])->assertSuccessful();
    expect(RateLimiter::attempts($daily))->toBe(0);
});

it('refuses Livewire calls without the second factor and lets logout through', function () {
    $admin = tfAdmin();
    tfEnable($admin);
    actingAs($admin);

    $this->withHeaders(['X-Livewire' => 'true'])->get('/admin/users')->assertForbidden();
    $this->post(route('filament.admin.auth.logout'))->assertRedirect();
});

it('sends guests and non-superadmins away from the 2FA pages', function () {
    $this->get(route('admin.two-factor.challenge'))->assertRedirect('/admin/login');
    actingAs(User::factory()->create(['role' => 'parent', 'is_superadmin' => false]));
    $this->get(route('admin.two-factor.setup'))->assertRedirect('/admin/login');
});

it('admin:two-factor-reset removes the second factor', function () {
    $admin = tfAdmin();
    tfEnable($admin);

    $this->artisan('admin:two-factor-reset', ['email' => 'Boss@Example.com'])->assertSuccessful();
    expect($admin->fresh()->two_factor_confirmed_at)->toBeNull()
        ->and($admin->fresh()->two_factor_secret)->toBeNull();
    $this->artisan('admin:two-factor-reset', ['email' => 'nobody@example.com'])->assertFailed();
});
