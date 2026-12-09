<?php

namespace App\Services;

use App\Enums\FamilyRole;
use App\Enums\PetPlan;
use App\Enums\Species;
use App\Enums\TokenAbility;
use App\Exceptions\ChildLoginException;
use App\Exceptions\FamilyException;
use App\Exceptions\PairingException;
use App\Models\ChildLoginPin;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\Pet;
use App\Models\PetCaretaker;
use App\Models\User;
use App\Services\Results\ChildSession;
use App\Services\Results\PetProfileChoice;
use App\Support\ClientIp;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

/**
 * PIN-only child login (M2-02).
 *
 * The parent generates a one-time 6-digit PIN for a child profile of their
 * family (POST /api/parent/generate-pin {child_id, pet_id?}); the child types
 * it on their own device (POST /api/child/pin-login, no account, no e-mail).
 * What the PIN does is decided under the row locks when it is used:
 *
 *  - new_pet  — child never paired, no pet_id: the child's own unborn pet is
 *               created (contract births it, M1-07b);
 *  - join_pet — child never paired, pet_id: the child becomes a caretaker of
 *               that shared pet and signs their own contract;
 *  - relogin  — child already a caretaker (or pet_id = their pet): only a new
 *               token for the same child / pet, nothing is re-paired.
 *
 * Security (6-digit space = 10^6 values):
 *  - only HMAC-SHA256(pin, APP_KEY) is stored; lookup by hash + hash_equals;
 *  - single use, 15 minutes, a new PIN for the child revokes its open one;
 *  - wrong, expired and used PINs get the same 422 `invalid_pin` (no
 *    enumeration of children, families or PIN states);
 *  - failed attempts per FAILURE_WINDOW_SECONDS (successes never reset the
 *    counters, so a parent can't launder an attack with their own PINs):
 *      · MAX_IP_FAILURES per IP → 429 for that IP only;
 *      · from STRICT_GLOBAL_FAILURES across all clients (a distributed guess
 *        run) the per-IP allowance drops to MAX_IP_FAILURES_STRICT and each
 *        network (IPv4 /24, IPv6 /48 — ClientIp::networkKey) gets at most
 *        MAX_NET_FAILURES_STRICT — an IP with no wrong code still signs in, so a
 *        handful of IPs can no longer lock every child out (AUDIT-2026-11-25 §2,
 *        was: 100 → everyone paused), and rotating IPv6 /64s out of one
 *        allocation buys no extra guesses (security review 2026-12-06);
 *      · MAX_GLOBAL_FAILURES = last-resort pause for everyone (needs ≥ 100
 *        networks at the strict allowance). Kept low on purpose: it bounds a
 *        distributed guess run to MAX_GLOBAL_FAILURES tries per window against
 *        a 1-in-a-million 6-digit PIN;
 *    plus the route throttle `pin-login` (per IP per minute).
 */
class ChildPinLoginService
{
    public const PIN_EXPIRY_MINUTES = PairingService::PIN_EXPIRY_MINUTES;

    public const MAX_IP_FAILURES = 10;

    /** From this many failures across all IPs, each IP gets only MAX_IP_FAILURES_STRICT. */
    public const STRICT_GLOBAL_FAILURES = 100;

    public const MAX_IP_FAILURES_STRICT = 2;

    /** Strict mode: wrong codes per network (IPv4 /24, IPv6 /48) per window. */
    public const MAX_NET_FAILURES_STRICT = 10;

    /** Last-resort pause for everyone — ≥ 100 networks at the strict allowance. */
    public const MAX_GLOBAL_FAILURES = 1000;

    public const FAILURE_WINDOW_SECONDS = 900;

    public const MODE_NEW_PET = 'new_pet';

    public const MODE_JOIN_PET = 'join_pet';

    public const MODE_RELOGIN = 'relogin';

    private const GLOBAL_KEY = 'child-pin-login:failures:global';

    public function __construct(
        private readonly FamilyService $families,
        private readonly PairingService $pairing,
        private readonly ChildProfileService $profiles,
    ) {}

    public static function hashPin(string $pin): string
    {
        return hash_hmac('sha256', $pin, (string) config('app.key'));
    }

    /**
     * Issue a one-time PIN for $child (a child of the parent's family).
     * `$profile` (M5-R01) is the new pet's breed / origin / age stage, kept
     * on the PIN until it creates the pet (ignored for join / re-login);
     * null = no profile chosen (old app builds) → the PIN creates a
     * legacy-profile pet on the pre-M5 rules. `$plan` (M3-11) is the new
     * pet's plan, kept on the PIN the same way (free → mutt only).
     * `$planChosen` (M5-F03): the parent sent `plan` explicitly — then a
     * challenge with the mutt (or no breed → mutt) is refused, unless the profile's
     * features contain `free_breed_challenge` (M6-U02, U4: new parent builds only).
     *
     * @return array{pin: string, expires_at: Carbon, child_id: int, pet_id: int|null, mode: string, pet_profile: array{breed: string, origin: string, age_stage: string, features: list<string>}|null, plan: string|null, trial_available: bool|null}
     *
     * @throws FamilyException child_not_found (404), pet_not_joinable (422),
     *                         already_paired (422), breed_locked (422),
     *                         challenge_requires_paid_breed (422)
     */
    public function generatePin(User $parent, int $childId, ?int $joinPetId, ?PetProfileChoice $profile = null, PetPlan $plan = PetPlan::Challenge, bool $planChosen = false): array
    {
        if (! $parent->isParent()) {
            throw new FamilyException('not_a_parent', 'Only a parent can generate a PIN.', 403);
        }

        // Warm the cats-switch cache outside the row locks (see login()).
        app(AppSettingsService::class)->storedCats();

        return DB::transaction(function () use ($parent, $childId, $joinPetId, $profile, $plan, $planChosen): array {
            // Lock order: parent user row → child user row → family row.
            User::whereKey($parent->id)->lockForUpdate()->first();

            $child = $this->profiles->childOfParentFamily($parent, $childId);
            if ($child === null) {
                throw new FamilyException('child_not_found', 'No such child in your family.', 404);
            }
            User::whereKey($child->id)->lockForUpdate()->first();

            $family = $this->families->familyOf($parent);
            Family::whereKey($family->id)->lockForUpdate()->first();

            $mode = $this->resolveMode($family, $child, $joinPetId, forGeneration: true);
            if ($mode === self::MODE_NEW_PET && $profile !== null) {
                // M5-R06-01: breed ↔ species, cats only when available (switch for this family + `species_cat`).
                $this->pairing->assertSpeciesAllowed($profile, $family);
                $this->pairing->assertProfileAllowed($profile, $plan);
                $this->pairing->assertColourAllowed($profile);
            }
            // M5-F03: an explicitly chosen challenge needs a paid breed (no profile → mutt).
            // M6-U02: unless the parent's build declared `free_breed_challenge` (U4, new apps only).
            if ($mode === self::MODE_NEW_PET && $planChosen) {
                $this->pairing->assertPlanAllowed($profile, $plan);
            }
            // M6-T01 (TRIAL_SPEC T1 / T14, David 2026-12-07): a trial build has no free plan and
            // only puppies / kittens for a new pet (an older dog comes later, with shelters).
            if ($mode === self::MODE_NEW_PET) {
                [$plan, $planChosen] = PairingService::applyTrialRules($profile, $plan, $planChosen);
            }
            // PAYMENTS_SPEC P4: no plan sent (builds before M3-09) → the challenge only for a
            // paid breed; a free breed (no profile → the mutt) is the free plan (never a
            // lockable challenge). M5-R06-01: "free" = `breed_configs.premium_unlock` false.
            if (! $planChosen) {
                $plan = PairingService::defaultPlanFor($profile?->breed ?? Species::Dog->freeBreed());
            }

            // One open PIN per child: a new one replaces the previous.
            ChildLoginPin::open()->where('child_user_id', $child->id)->update(['revoked_at' => now()]);

            $expiresAt = now()->addMinutes(self::PIN_EXPIRY_MINUTES)->startOfSecond();
            // No profile (old app builds) → no options → a legacy-profile pet (pre-M5 rules).
            $options = $mode === self::MODE_NEW_PET ? $profile?->toArray() : null;
            $newPetPlan = $mode === self::MODE_NEW_PET ? $plan : null;
            $pin = $this->insertUniquePin($family, $child, $parent, $joinPetId, $expiresAt, $options, $newPetPlan);

            return [
                'pin' => $pin,
                'expires_at' => $expiresAt,
                'child_id' => $child->id,
                'pet_id' => $joinPetId,
                'mode' => $mode,
                'pet_profile' => $options,
                'plan' => $newPetPlan?->value,
                // M3-13 (David 2026-10-08): no free trial any more. Deprecated, always
                // null — `false` would make TestFlight 3.0.0 say "already had a free
                // trial" (QA PR #83 m1). Kept in the shape for old app builds.
                // M6-T01: a trial build learns whether this family still has its one trial
                // (null for every older build, as before).
                'trial_available' => $mode === self::MODE_NEW_PET && PairingService::offersTrial($profile)
                    ? PairingService::familyHasTrial($family->refresh())
                    : null,
            ];
        });
    }

    /**
     * Consume a PIN and sign the child in on this device.
     *
     * @param  list<string>  $clientFeatures  ClientFeature values this child device supports (M5-R02):
     *                                        a new pet gets only features the parent's PIN AND this device declared.
     *
     * @throws ChildLoginException
     */
    public function login(string $pin, string $deviceName, string $ip, array $clientFeatures = []): ChildSession
    {
        // IPv6 is keyed on its /64 (a client usually owns the whole prefix).
        $ipKey = 'child-pin-login:failures:ip:'.ClientIp::rateLimitKey($ip);
        $netKey = 'child-pin-login:failures:net:'.ClientIp::networkKey($ip);
        $this->assertNotLockedOut($ipKey, $netKey);

        $hash = self::hashPin($pin);
        $candidate = ChildLoginPin::open()->where('pin_hash', $hash)->first();

        if ($candidate === null
            || ! hash_equals($candidate->pin_hash, $hash)
            || ! $candidate->expires_at->isFuture()) {
            $this->recordFailure($ipKey, $netKey, $ip);

            throw ChildLoginException::invalidPin();
        }

        // Warm the cats-switch cache outside the row locks (a cache miss inside
        // the transaction would upsert the shared cache row while holding them).
        app(AppSettingsService::class)->storedCats();

        try {
            return DB::transaction(function () use ($candidate, $deviceName, $clientFeatures): ChildSession {
                // Lock order (backend/CLAUDE.md): parent → child → family, then
                // the PIN row; re-validated under the locks.
                if ($candidate->created_by !== null) {
                    User::whereKey($candidate->created_by)->lockForUpdate()->first();
                }
                $child = User::whereKey($candidate->child_user_id)->lockForUpdate()->first();
                $family = Family::whereKey($candidate->family_id)->lockForUpdate()->first();
                $locked = ChildLoginPin::whereKey($candidate->id)->lockForUpdate()->first();

                if ($locked === null || ! $locked->isUsable()) {
                    // Used / revoked by a concurrent request.
                    throw ChildLoginException::invalidPin();
                }

                if ($child === null || $family === null || ! $child->isChild()
                    || ! FamilyMember::where('family_id', $family->id)->where('user_id', $child->id)
                        ->where('role', FamilyRole::Child->value)->exists()) {
                    throw new PairingException('The child profile is no longer part of this family.');
                }

                $mode = $this->resolveMode($family, $child, $locked->pet_id, forGeneration: false);
                $this->assertDeviceCanShowPet($mode, $child, $family, $locked, $clientFeatures);

                $joined = false;
                if ($mode === self::MODE_RELOGIN) {
                    $pet = $child->currentPet();
                } else {
                    // First pairing of this profile.
                    if ($child->parent_id === null) {
                        // Deprecated mirror (M2-01b).
                        $child->forceFill([
                            'parent_id' => $locked->created_by ?? $family->parents()->value('users.id'),
                        ])->saveQuietly();
                    }
                    // M6-U02 (U4 / K3): »free breed + challenge« is the PARENT's choice — read from the
                    // PIN's own features (the parent's build), before the child-device intersection.
                    $storedProfile = $locked->pet_options !== null ? PetProfileChoice::fromArray($locked->pet_options) : null;
                    ['pet' => $pet, 'joined_existing' => $joined] = $this->pairing->attachChildToPet(
                        // A PIN without options (issued before M5-R01) → legacy-profile pet.
                        // M5-R02: features = parent PIN ∩ this child device (both apps must show them).
                        $family, $child, $locked->pet_id, $storedProfile?->withOnlyFeatures($clientFeatures),
                        // M3-11: a PIN from an old app build has no plan → challenge.
                        $locked->plan ?? PetPlan::Challenge,
                        PairingService::allowsFreeBreedChallenge($storedProfile),
                        // M6-T01: the family's trial — the PARENT's build offered it.
                        PairingService::offersTrial($storedProfile),
                    );
                }

                if ($pet === null) {
                    throw new PairingException('The child has no pet.');
                }

                $locked->forceFill(['consumed_at' => now()])->save();

                $token = $this->issueChildToken($child, ChildProfileService::deviceLabel($deviceName));

                return new ChildSession($token, $child, $pet, $mode, $joined);
            });
        } catch (PairingException|FamilyException $e) {
            // The PIN matched but can no longer do what it was issued for
            // (e.g. the shared pet ended, the child got another pet). Kill it
            // so it can't be retried; the parent issues a new one.
            ChildLoginPin::whereKey($candidate->id)->whereNull('consumed_at')->update(['revoked_at' => now()]);
            Log::info('Child PIN login refused after a match', ['pin_id' => $candidate->id, 'reason' => $e->getMessage()]);

            throw new ChildLoginException('pin_not_usable', 'This code can no longer be used. Ask your parent for a new code.');
        }
    }

    /**
     * M2-11 profile switching (David 2026-10-14): the signed-in parent opens a
     * session for one of their family's children ON THIS PHONE — no PIN (the
     * parent is already authenticated). The way back to the parent is a real
     * parent re-login (password or Google / Apple — David 2026-10-14); the app
     * revokes the parent token when it switches to the child. Same result as a PIN re-login (`mode: relogin`): a `child`
     * token through issueChildToken() (MAX_DEVICES rule included).
     *
     * Shared-phone sessions per (parent, child): the token name starts with
     * sharedTokenPrefix($parent); at most MAX_SHARED_SESSIONS (one per phone —
     * the app reuses its stored token), the oldest dropped first. They are
     * outside the child's own-device limit (pruneDevices). Only a child that already cares for a pet (409
     * `no_pet` otherwise — the first pairing still goes through a PIN, which
     * carries the pet profile). Lock order parent → child → family.
     *
     * @param  list<string>  $clientFeatures
     *
     * @throws ChildLoginException child_not_found (404), no_pet (409), app_update_required (422)
     */
    public function deviceSession(User $parent, User $child, string $deviceName, array $clientFeatures = []): ChildSession
    {
        return DB::transaction(function () use ($parent, $child, $deviceName, $clientFeatures): ChildSession {
            User::whereKey($parent->id)->lockForUpdate()->first();
            $lockedChild = User::whereKey($child->id)->lockForUpdate()->first();
            $familyId = FamilyMember::where('user_id', $child->id)->where('role', FamilyRole::Child->value)->value('family_id');
            $family = $familyId !== null ? Family::whereKey($familyId)->lockForUpdate()->first() : null;

            if ($lockedChild === null || ! $lockedChild->isChild() || $family === null
                || ! FamilyMember::where('family_id', $family->id)->where('user_id', $parent->id)
                    ->where('role', FamilyRole::Parent->value)->exists()) {
                throw new ChildLoginException('child_not_found', 'No such child in your family.', 404);
            }

            $pet = $lockedChild->currentPet();
            if ($pet === null) {
                throw new ChildLoginException('no_pet', 'This child has no pet yet. Pair the child with a PIN first.', 409);
            }

            $species = $pet->species instanceof Species ? $pet->species : (Species::tryFrom((string) $pet->species) ?? Species::Dog);
            if (! SpeciesAvailability::appSupports($species, $clientFeatures)) {
                throw new ChildLoginException('app_update_required', 'Update the app to look after this pet.');
            }

            // Keep this parent's newest MAX_SHARED_SESSIONS - 1 shared sessions of the child,
            // then add one (fix 2026-10-21): the same parent account can play as the child on
            // several phones (a family's two phones, App Store review on the demo account).
            // Replacing ALL of them signed every other phone out — the app reuses its stored
            // token, so a fresh session here means a phone that has none yet.
            $prefix = self::sharedTokenPrefix($parent);
            $shared = fn () => $lockedChild->tokens()->where('name', 'like', addcslashes($prefix, '\\%_').'%');
            $keep = $shared()->orderByDesc('id')->limit(self::MAX_SHARED_SESSIONS - 1)->pluck('id');
            $shared()->whereNotIn('id', $keep)->delete();
            $token = $this->issueChildToken($lockedChild, $prefix.ChildProfileService::deviceLabel($deviceName));

            return new ChildSession($token, $lockedChild, $pet, self::MODE_RELOGIN, false);
        });
    }

    /** Token-name prefix of the shared-phone session a parent opened for a child (M2-11). */
    public static function sharedTokenPrefix(User $parent): string
    {
        return self::SHARED_TOKEN_PREFIX.$parent->id.':';
    }

    /** Shared-phone sessions one parent may hold for one child (one per phone; fix 2026-10-21). */
    public const MAX_SHARED_SESSIONS = 3;

    /** Child tokens named `shared:p{parentId}:{label}` = a parent's shared-phone session (M2-11). */
    public const SHARED_TOKEN_PREFIX = 'shared:p';

    /**
     * A child token (ability `child`) + the MAX_DEVICES rule — the one path
     * for PIN login and the parent's device session.
     */
    private function issueChildToken(User $child, string $name): string
    {
        $token = $child->createToken($name, TokenAbility::abilitiesFor($child))->plainTextToken;
        $this->profiles->pruneDevices($child);

        return $token;
    }

    /**
     * M5-R06-01 (plan T4): a child app build without `species_cat` can't show a
     * cat — signing in to a cat (new, shared or re-login) → 422
     * `app_update_required`; the PIN stays usable (update the app, try again).
     * A NEW cat additionally needs the cats switch for the PIN's family at
     * login time (M5-R06-09: /admin → Funkcije): switched off since the PIN
     * was issued → the PIN is revoked (`pin_not_usable`). Join / re-login to
     * an existing cat never depends on the switch.
     *
     * @param  list<string>  $clientFeatures
     *
     * @throws ChildLoginException|PairingException
     */
    private function assertDeviceCanShowPet(string $mode, User $child, Family $family, ChildLoginPin $pin, array $clientFeatures): void
    {
        $species = match ($mode) {
            self::MODE_NEW_PET => $pin->pet_options !== null ? PetProfileChoice::fromArray($pin->pet_options)->species : Species::Dog,
            self::MODE_JOIN_PET => Pet::whereKey($pin->pet_id)->value('species'),
            default => ($pin->pet_id !== null ? Pet::whereKey($pin->pet_id)->value('species') : null)
                ?? $child->currentPet()?->species,
        };
        $species = $species instanceof Species ? $species : (Species::tryFrom((string) $species) ?? Species::Dog);

        if (! SpeciesAvailability::appSupports($species, $clientFeatures)) {
            throw new ChildLoginException('app_update_required', 'Update the app to look after this pet.');
        }

        if ($mode === self::MODE_NEW_PET && $species === Species::Cat && ! app(SpeciesAvailability::class)->catsEnabledFor($family)) {
            throw new PairingException('Cats are not available any more.');
        }
    }

    /**
     * new_pet | join_pet | relogin for this child and PIN target.
     *
     * @throws FamilyException (generation) / PairingException (login)
     */
    private function resolveMode(Family $family, User $child, ?int $joinPetId, bool $forGeneration): string
    {
        $caretakerPetIds = PetCaretaker::where('user_id', $child->id)->pluck('pet_id');

        if ($joinPetId !== null && $caretakerPetIds->contains($joinPetId)) {
            return self::MODE_RELOGIN;
        }

        if ($caretakerPetIds->isNotEmpty()) {
            if ($joinPetId === null) {
                return self::MODE_RELOGIN;
            }

            // A paired child can't move to another pet (new pet after game
            // over / switching pets is an open question for David, ADR-012).
            $this->refuse($forGeneration, 'already_paired', 'This child already has a pet.');
        }

        if ($joinPetId === null) {
            return self::MODE_NEW_PET;
        }

        $pet = Pet::where('family_id', $family->id)->find($joinPetId);
        if ($pet === null || ! $pet->is_active || $pet->is_game_over) {
            $this->refuse($forGeneration, 'pet_not_joinable', 'This pet cannot get another caretaker.');
        }

        return self::MODE_JOIN_PET;
    }

    private function refuse(bool $forGeneration, string $reason, string $message): never
    {
        if ($forGeneration) {
            throw new FamilyException($reason, $message);
        }

        throw new PairingException($message);
    }

    /**
     * @param  array<string, string>|null  $petOptions
     */
    private function insertUniquePin(Family $family, User $child, User $parent, ?int $joinPetId, Carbon $expiresAt, ?array $petOptions = null, ?PetPlan $plan = null): string
    {
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $pin = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $hash = self::hashPin($pin);

            // An expired-but-open row with the same value must not block it.
            ChildLoginPin::open()->where('pin_hash', $hash)->where('expires_at', '<=', now())
                ->update(['revoked_at' => now()]);

            try {
                // Savepoint: a unique violation must not abort the outer
                // PostgreSQL transaction.
                DB::transaction(fn () => ChildLoginPin::create([
                    'family_id' => $family->id,
                    'child_user_id' => $child->id,
                    'created_by' => $parent->id,
                    'pet_id' => $joinPetId,
                    'pin_hash' => $hash,
                    'expires_at' => $expiresAt,
                    'pet_options' => $petOptions,
                    'plan' => $plan?->value,
                ]));

                return $pin;
            } catch (UniqueConstraintViolationException) {
                // Another open PIN has this value — draw again.
            }
        }

        throw new \RuntimeException('Could not allocate a unique child PIN.');
    }

    private function assertNotLockedOut(string $ipKey, string $netKey): void
    {
        $limits = RateLimiter::attempts(self::GLOBAL_KEY) >= self::STRICT_GLOBAL_FAILURES
            ? [[$ipKey, self::MAX_IP_FAILURES_STRICT], [$netKey, self::MAX_NET_FAILURES_STRICT]]
            : [[$ipKey, self::MAX_IP_FAILURES]];
        $limits[] = [self::GLOBAL_KEY, self::MAX_GLOBAL_FAILURES];

        foreach ($limits as [$key, $max]) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                throw new ChildLoginException(
                    'too_many_attempts',
                    'Too many wrong codes. Try again later.',
                    429,
                    max(1, RateLimiter::availableIn($key)),
                );
            }
        }
    }

    private function recordFailure(string $ipKey, string $netKey, string $ip): void
    {
        RateLimiter::hit($ipKey, self::FAILURE_WINDOW_SECONDS);
        RateLimiter::hit($netKey, self::FAILURE_WINDOW_SECONDS);
        $global = RateLimiter::hit(self::GLOBAL_KEY, self::FAILURE_WINDOW_SECONDS);

        if ($global === self::STRICT_GLOBAL_FAILURES) {
            Log::warning('Child PIN login: many failed attempts across IPs, strict per-IP limit on', [
                'window_seconds' => self::FAILURE_WINDOW_SECONDS,
                'last_ip' => $ip,
            ]);
        }
        if ($global === self::MAX_GLOBAL_FAILURES) {
            Log::warning('Child PIN login: global failed-attempt limit reached, PIN login paused', [
                'window_seconds' => self::FAILURE_WINDOW_SECONDS,
                'last_ip' => $ip,
            ]);
        }
    }
}
