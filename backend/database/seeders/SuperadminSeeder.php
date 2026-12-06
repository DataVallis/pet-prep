<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SuperadminSeeder extends Seeder
{
    /**
     * Creates the superadmin account for the Filament admin panel — only when it
     * does not exist yet (security fix 2026-12-05, AUDIT-2026-11-25 §1.1).
     *
     * - The password is never in the repository: `SUPERADMIN_PASSWORD` (env) or,
     *   outside production, a random one printed once to the console.
     * - In production without both `SUPERADMIN_EMAIL` and `SUPERADMIN_PASSWORD`
     *   nothing is created (no default account there — David 2026-12-05).
     * - An existing account is never touched: a later `db:seed` must not reset a
     *   rotated password (the old `updateOrCreate` did exactly that).
     */
    public function run(): void
    {
        $production = app()->environment('production');
        $configured = (string) config('app.superadmin.email');
        if ($configured === '' && $production) {
            // David 2026-12-05: the seeded admin@petprep.io is gone from production; the
            // superadmins are real people's accounts, never a default one.
            $this->command?->warn('SUPERADMIN_EMAIL is not set — no superadmin created.');

            return;
        }
        $email = User::normalizeEmail($configured !== '' ? $configured : 'admin@petprep.io');

        if (User::whereRaw('lower(email) = ?', [$email])->exists()) {
            $this->command?->info("Superadmin {$email} already exists — left unchanged.");

            return;
        }

        $password = (string) config('app.superadmin.password');
        if ($password === '') {
            if ($production) {
                $this->command?->warn('SUPERADMIN_PASSWORD is not set — no superadmin created.');

                return;
            }
            $password = Str::password(24);
            $this->command?->warn("Superadmin {$email} created with a random password: {$password}");
        }

        User::forceCreate([
            'name' => 'PetPrep Superadmin',
            'email' => $email,
            'password' => $password,
            'role' => UserRole::Parent->value,
            'is_superadmin' => true,
            'email_verified_at' => now(),
        ]);
    }
}
