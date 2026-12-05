<?php

use App\Models\User;
use Database\Seeders\SuperadminSeeder;
use Illuminate\Support\Facades\Hash;

/*
| Security fix 2026-12-05 (AUDIT-2026-11-25 §1.1): no superadmin password in the
| repository, and a seed never resets an existing (rotated) password.
*/

it('creates the superadmin with the password from SUPERADMIN_PASSWORD', function () {
    config(['app.superadmin.email' => 'Boss@Example.com']);
    config(['app.superadmin.password' => 'a-very-long-secret-1']);

    $this->seed(SuperadminSeeder::class);

    $admin = User::where('email', 'boss@example.com')->sole();
    expect($admin->is_superadmin)->toBeTrue()
        ->and(Hash::check('a-very-long-secret-1', $admin->password))->toBeTrue();
});

it('never resets the password of an existing superadmin', function () {
    User::factory()->create(['email' => 'admin@petprep.io', 'role' => 'parent', 'is_superadmin' => true, 'password' => 'rotated-password-99']);
    config(['app.superadmin.password' => 'something-else-entirely']);

    $this->seed(SuperadminSeeder::class);

    expect(Hash::check('rotated-password-99', User::where('email', 'admin@petprep.io')->sole()->password))->toBeTrue();
});

it('outside production without SUPERADMIN_PASSWORD uses a random password', function () {
    $this->seed(SuperadminSeeder::class);

    $admin = User::where('email', 'admin@petprep.io')->sole();
    expect($admin->password)->not->toBeNull()
        ->and(Hash::check('password', $admin->password))->toBeFalse();
});

it('creates nothing in production without SUPERADMIN_PASSWORD', function () {
    $this->app['env'] = 'production';

    // db:seed would ask for confirmation in production — run the seeder itself.
    app(SuperadminSeeder::class)->run();

    expect(User::where('email', 'admin@petprep.io')->exists())->toBeFalse();
});

it('creates no default admin@petprep.io in production, even with a password set', function () {
    $this->app['env'] = 'production';
    config(['app.superadmin.password' => 'a-very-long-secret-1']);

    app(SuperadminSeeder::class)->run();

    expect(User::where('email', 'admin@petprep.io')->exists())->toBeFalse()
        ->and(User::count())->toBe(0);
});
