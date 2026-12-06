<?php

use App\Filament\Auth\EditProfile;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

/*
| /admin/profile (security review 2026-12-06): a new e-mail or password needs the
| current password, so a hijacked admin session can't take the account over.
*/

beforeEach(function () {
    $this->admin = User::factory()->create([
        'role' => 'parent',
        'is_superadmin' => true,
        'email' => 'boss@example.com',
        'password' => 'old-password-123',
    ]);
    actingAs($this->admin);
});

it('refuses a new password without the current password', function () {
    Livewire::test(EditProfile::class)
        ->fillForm(['password' => 'Brand-New-Password-1', 'passwordConfirmation' => 'Brand-New-Password-1'])
        ->call('save')
        ->assertHasFormErrors(['currentPassword' => 'required']);

    expect(Hash::check('old-password-123', $this->admin->fresh()->password))->toBeTrue();
});

it('refuses a new password with a wrong current password', function () {
    Livewire::test(EditProfile::class)
        ->fillForm(['password' => 'Brand-New-Password-1', 'passwordConfirmation' => 'Brand-New-Password-1', 'currentPassword' => 'nope-nope-nope'])
        ->call('save')
        ->assertHasFormErrors(['currentPassword']);

    expect(Hash::check('old-password-123', $this->admin->fresh()->password))->toBeTrue();
});

it('refuses a new e-mail without the current password', function () {
    Livewire::test(EditProfile::class)
        ->fillForm(['email' => 'thief@example.com'])
        ->call('save')
        ->assertHasFormErrors(['currentPassword' => 'required']);

    expect($this->admin->fresh()->email)->toBe('boss@example.com');
});

it('refuses a new password shorter than 12 characters', function () {
    Livewire::test(EditProfile::class)
        ->fillForm(['password' => 'Short-pw1', 'passwordConfirmation' => 'Short-pw1', 'currentPassword' => 'old-password-123'])
        ->call('save')
        ->assertHasFormErrors(['password']);
});

it('changes the password with the right current password', function () {
    Livewire::test(EditProfile::class)
        ->fillForm(['password' => 'Brand-New-Password-1', 'passwordConfirmation' => 'Brand-New-Password-1', 'currentPassword' => 'old-password-123'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Hash::check('Brand-New-Password-1', $this->admin->fresh()->password))->toBeTrue();
});

it('changes only the name without the current password', function () {
    Livewire::test(EditProfile::class)
        ->fillForm(['name' => 'David'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->admin->fresh()->name)->toBe('David');
});
