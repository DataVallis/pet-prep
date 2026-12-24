<?php

namespace App\Services\Push;

use App\Enums\DevicePlatform;
use App\Models\DevicePushToken;
use App\Models\FamilyMember;
use App\Models\User;
use App\Support\RequestLocale;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Push device registry (M3-02): `POST /api/devices` / `DELETE /api/devices/{token}`.
 *
 * An Expo token belongs to an app install; there is one row per (user,
 * install). Registering it again (app start, login) refreshes the caller's row.
 * M2-11 (profile switching, David 2026-10-14): a family phone may carry a
 * parent AND a child session at once — rows of OTHER users of the caller's
 * family that are tied to a live Sanctum session stay, so both get their own
 * pushes (texts by each row's audience, unchanged). Every other row of the
 * install (another family, or no live session) is moved away, so a phone never
 * gets a stranger's pushes. Each row is tied to the Sanctum token that
 * registered it: deleting that token (logout, revoke, prune) deletes the row
 * (FK cascade) — a profile signed out on the phone stops getting pushes there.
 *
 * Shared phone follows the pet opened last (David 2026-11-02): a
 * registration by a CHILD user stamps `followed_at` on that child's row — the
 * app registers on every sign-in / profile switch / cold start, so the latest
 * child row of an install is the pet opened last there. Child-audience pushes
 * go only to that row (`followedChildRows()`, applied at delivery); parent
 * registrations never touch it, parent rows are never filtered.
 *
 * Language (M1-18): `$locale` is the explicit `locale` body field (en | sl)
 * — stored, and refreshed on every re-registration that sends it. Without
 * it the stored language is kept; a new row gets `locales.unstated_device`
 * ('sl': every app build before M1-18 is Slovenian-only and sends none).
 * The language and the 12 h clock belong to the PHONE, not to the profile: a
 * registration that states them writes them to every row of the install, so on
 * a shared phone the other profiles' pushes switch too (2026-12-24: the app was
 * Slovenian, the pushes of the profile not signed in at the switch English).
 *
 * iOS app transfer (David 2026-12-22, »dvojne notifikacije isti čas slo in en«):
 * 4.2.1 is the first iOS build of the new Apple team. iOS hides the old team's
 * keychain from it, so the updated app gets a new Expo token (and forgets the
 * session and the language) while the old token keeps delivering to the same
 * phone. `retireInstallsBeforeTransfer()` turns the old registration off.
 */
class PushDeviceService
{
    /** The first iOS version built by the new Apple team (its keychain, so its Expo token, starts empty). */
    public const IOS_TRANSFER_VERSION = '4.2.1';

    public const REASON_REPLACED = 'replaced_after_ios_transfer';

    public function register(
        User $user,
        string $expoPushToken,
        DevicePlatform $platform,
        ?string $appVersion,
        ?PersonalAccessToken $accessToken,
        ?string $locale = null,
        ?bool $hour12 = null,
    ): DevicePushToken {
        $now = now();
        $locale = RequestLocale::isSupported($locale) ? $locale : null;
        $unstated = config('locales.unstated_device');
        $insertLocale = $locale ?? (RequestLocale::isSupported(is_string($unstated) ? $unstated : null) ? $unstated : null);
        // Microseconds kept (the query grammar's default format drops them), so two quick switches never tie.
        $followed = $user->isChild() ? $now->format('Y-m-d H:i:s.u') : null;
        $accessTokenId = $accessToken !== null && $accessToken->exists ? $accessToken->getKey() : null;

        // Other accounts on this install: keep family members with a live
        // session (shared family phone, M2-11); move it away from everyone else.
        $others = DevicePushToken::where('expo_push_token', $expoPushToken)
            ->where('user_id', '!=', $user->id)
            ->get(['id', 'user_id', 'personal_access_token_id']);
        $familyId = $others->isEmpty() ? null : FamilyMember::where('user_id', $user->id)->value('family_id');
        $familyUserIds = $familyId === null ? [] : FamilyMember::where('family_id', $familyId)
            ->whereIn('user_id', $others->pluck('user_id')->all())
            ->pluck('user_id')->map(fn ($id): int => (int) $id)->all();
        foreach ($others as $other) {
            if (in_array((int) $other->user_id, $familyUserIds, true) && $other->personal_access_token_id !== null) {
                continue;
            }
            $other->delete();
            // Audit a move to another account (PR #35 review) — ids only, never the token.
            Log::info('Push: device moved to another account', [
                'device_push_token_id' => $other->id,
                'from_user_id' => $other->user_id,
                'to_user_id' => $user->id,
            ]);
        }

        // Atomic insert-or-update on (user, token) (ON CONFLICT): two
        // concurrent registrations of one install can't create two rows.
        DevicePushToken::upsert([[
            'user_id' => $user->id,
            'personal_access_token_id' => $accessTokenId,
            'expo_push_token' => $expoPushToken,
            'platform' => $platform->value,
            'app_version' => $appVersion,
            'locale' => $insertLocale,
            // David 2026-11-16: the phone's own 12 h setting (null = unknown → 24 h); kept when not sent.
            'hour12' => $hour12,
            'last_seen_at' => $now,
            'followed_at' => $followed,
            'disabled_at' => null,
            'disabled_reason' => null,
        ]], ['user_id', 'expo_push_token'], [
            'user_id', 'personal_access_token_id', 'platform', 'app_version',
            'last_seen_at', 'disabled_at', 'disabled_reason', 'updated_at',
            ...($locale !== null ? ['locale'] : []),
            ...($hour12 !== null ? ['hour12'] : []),
            ...($followed !== null ? ['followed_at'] : []),
        ]);

        // The other profiles kept on this phone (shared family phone) follow its language and clock.
        $phoneSettings = array_filter(['locale' => $locale, 'hour12' => $hour12], fn ($value): bool => $value !== null);
        if ($phoneSettings !== []) {
            DevicePushToken::where('expo_push_token', $expoPushToken)
                ->where('user_id', '!=', $user->id)
                ->update($phoneSettings);
        }

        if ($platform === DevicePlatform::Ios && self::isTransferredBuild($appVersion)) {
            $this->retireInstallsBeforeTransfer($user, $expoPushToken);
        }

        return DevicePushToken::where('user_id', $user->id)->where('expo_push_token', $expoPushToken)->firstOrFail();
    }

    /**
     * Disable the installs this user left behind when the phone moved to the
     * new team's build: iOS tokens on which the user has a row of an older
     * version and which nobody opened since the new token first registered.
     * The whole old install goes quiet (all its profiles), so a parent and the
     * children of a shared phone don't have to be opened one by one. Another
     * device of the user still on the old version comes back by itself: every
     * app start registers again and clears `disabled_at`.
     */
    private function retireInstallsBeforeTransfer(User $user, string $newToken): void
    {
        $newSince = DevicePushToken::where('expo_push_token', $newToken)->min('created_at');
        if ($newSince === null) {
            return;
        }
        $tokens = DevicePushToken::enabled()
            ->where('user_id', $user->id)
            ->where('platform', DevicePlatform::Ios->value)
            ->where('expo_push_token', '!=', $newToken)
            ->get(['expo_push_token', 'app_version'])
            ->reject(fn (DevicePushToken $row): bool => self::isTransferredBuild($row->app_version))
            ->pluck('expo_push_token')->unique();

        foreach ($tokens as $token) {
            if (DevicePushToken::where('expo_push_token', $token)->where('last_seen_at', '>=', $newSince)->exists()) {
                continue; // opened after the new install appeared: a second, living device
            }
            DevicePushToken::enabled()->where('expo_push_token', $token)->pluck('id')
                ->each(fn (int $id) => $this->disable($id, self::REASON_REPLACED));
        }
    }

    /** "4.2.1 (abc1234)" → true from {@see IOS_TRANSFER_VERSION} on; unknown versions are old. */
    private static function isTransferredBuild(?string $appVersion): bool
    {
        return preg_match('/^\d+(\.\d+)*/', (string) $appVersion, $m) === 1
            && version_compare($m[0], self::IOS_TRANSFER_VERSION, '>=');
    }

    /**
     * Shared phone follows the pet opened last (David 2026-11-02): per Expo
     * token, the id of the row with the latest `followed_at` (ties by id) —
     * the child whose pet was opened on that install last. Tokens without any
     * stamped row (legacy, before the rule) are absent: callers keep every
     * child row of those.
     *
     * @param  list<string>  $expoPushTokens
     * @return array<string, int> token => followed row id
     */
    public function followedChildRows(array $expoPushTokens): array
    {
        if ($expoPushTokens === []) {
            return [];
        }

        $followed = [];
        DevicePushToken::whereIn('expo_push_token', array_values(array_unique($expoPushTokens)))
            ->whereNotNull('followed_at')
            ->orderByDesc('followed_at')
            ->orderByDesc('id')
            ->get(['id', 'expo_push_token'])
            ->each(function (DevicePushToken $row) use (&$followed): void {
                $followed[$row->expo_push_token] ??= (int) $row->id;
            });

        return $followed;
    }

    /**
     * Remove the caller's own registration of this token. Someone else's
     * token (or an unknown one) is left alone — the answer is the same.
     */
    public function unregister(User $user, string $expoPushToken): int
    {
        return DevicePushToken::where('expo_push_token', $expoPushToken)
            ->where('user_id', $user->id)
            ->delete();
    }

    /**
     * Expo says the install can't receive pushes any more (app removed,
     * notifications turned off for good): stop sending until it registers again.
     */
    public function disable(int $deviceId, string $reason): void
    {
        $updated = DevicePushToken::whereKey($deviceId)
            ->whereNull('disabled_at')
            ->update(['disabled_at' => now(), 'disabled_reason' => mb_substr($reason, 0, 64)]);

        if ($updated > 0) {
            Log::info('Push: device disabled', ['device_push_token_id' => $deviceId, 'reason' => $reason]);
        }
    }

    /**
     * Account / child profile deletion (M2-08).
     *
     * @param  list<int>  $userIds
     */
    public function removeForUsers(array $userIds): int
    {
        if ($userIds === []) {
            return 0;
        }

        return DevicePushToken::whereIn('user_id', $userIds)->delete();
    }
}
