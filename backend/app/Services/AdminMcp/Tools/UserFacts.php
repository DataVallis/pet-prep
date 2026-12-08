<?php

namespace App\Services\AdminMcp\Tools;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * What the admin MCP may say about a user. A child (a minor) is described by id,
 * role, created and last app use only — never a name, e-mail or birth year. A parent
 * adds verification, sign-in providers, time zone and the admin link — no name or
 * e-mail either (QA #1819 M2: personal data stays on the server).
 */
final class UserFacts
{
    /**
     * @return array<string, mixed>
     */
    public static function of(?User $user, bool $asChild = false): array
    {
        if ($user === null) {
            return ['missing' => true];
        }

        $lastUse = DB::table('personal_access_tokens')
            ->where('tokenable_type', $user->getMorphClass())
            ->where('tokenable_id', $user->id)
            ->max('last_used_at');

        $base = [
            'id' => $user->id,
            'role' => Facts::value($user->role),
            'created_at' => Facts::value($user->created_at),
            'last_app_use_at' => $lastUse === null ? null : Facts::value(Carbon::parse($lastUse, 'UTC')),
        ];

        if ($asChild || $user->isChild()) {
            return $base + ['parent_id' => $user->parent_id];
        }

        // Parents too only by id (QA #1819 M2): no name or e-mail leaves the server through
        // the MCP — the admin opens admin_url for contact details.
        return $base + [
            'email_verified_at' => Facts::value($user->email_verified_at),
            'is_superadmin' => $user->isSuperadmin(),
            'timezone' => $user->timezone,
            'linked_providers' => $user->linkedProviders(),
            'admin_url' => url('/admin/users/'.$user->id.'/edit'),
        ];
    }
}
