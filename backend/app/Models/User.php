<?php

namespace App\Models;

use App\Enums\ClientFeature;
use App\Enums\MediaDisplay;
use App\Enums\TimeFormat;
use App\Enums\UserRole;
use App\Services\FamilyService;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Family timezone when none is set (M1-03). Matches the column default.
     */
    public const DEFAULT_TIMEZONE = 'Europe/Ljubljana';

    /**
     * Family sync for the deprecated columns (M2-01, ADR-012). Until the
     * mobile app stops relying on users.parent_id / users.timezone /
     * pets.user_id, code that writes only the old columns (seeders, admin,
     * old tests) still lands in the family model:
     *  - a new parent gets a family; a child linked via parent_id joins the
     *    parent's family;
     *  - a parent's users.timezone change is copied to the family.
     * New code writes the family directly (FamilyService).
     */
    protected static function booted(): void
    {
        static::created(function (User $user): void {
            if ($user->isParent() || ($user->isChild() && $user->parent_id !== null)) {
                app(FamilyService::class)->ensureFamilyFor($user);
            }
        });

        static::updated(function (User $user): void {
            if ($user->isChild() && $user->parent_id !== null && $user->wasChanged('parent_id')) {
                app(FamilyService::class)->ensureFamilyFor($user);
            }

            if ($user->isParent() && $user->wasChanged('timezone') && $user->timezone) {
                $familyId = FamilyMember::where('user_id', $user->id)->value('family_id');
                if ($familyId !== null) {
                    Family::whereKey($familyId)->update(['timezone' => $user->timezone]);
                    if ($user->relationLoaded('family') && $user->family !== null) {
                        $user->family->setRawAttributes(
                            array_merge($user->family->getAttributes(), ['timezone' => $user->timezone]),
                            true,
                        );
                    }
                }
            }
        });
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'timezone',
        'is_superadmin',
        'parent_id',
        'pairing_pin',
        'pin_expires_at',
        'pairing_pet_id',
        'revenuecat_id',
        // M5-R14 – R20 follow-up: the app build's features (RecordClientFeatures), server-side only.
        'client_features',
        'client_features_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        // M0-16: admin second factor — never serialised.
        'two_factor_secret',
        'two_factor_recovery_codes',
        'pairing_pin',
        'revenuecat_id',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            // M6-S19: objected to their data in Klaviyo (KlaviyoProfile::exclude only).
            'klaviyo_opted_out_at' => 'datetime',
            // M6-S19: consent to news by e-mail given in the app (NewsConsentService; an unsubscribe in Klaviyo clears it).
            'news_consent_at' => 'datetime',
            'password' => 'hashed',
            // M0-16: admin second factor (TwoFactorService only).
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'two_factor_last_step' => 'integer',
            'role' => UserRole::class,
            'is_superadmin' => 'boolean',
            'pin_expires_at' => 'datetime',
            'birth_year' => 'integer',
            // M5-T12: parent-only accessibility switch on a child profile (pushes instead of steps).
            'adapted_mode' => 'boolean',
            // M5-T11: »Prikaz: Video / Slika« of a child profile (display preference).
            'media_display' => MediaDisplay::class,
            // M5-T17: »Lažje kretnje« — parent-only switch on a child profile (hold instead of swipe).
            'easy_gestures' => 'boolean',
            // GAMES_SPEC phase 1: »Zvoki in vibracija v igrah« — parent-only switch (default on).
            'game_feedback' => 'boolean',
            // M5-R14 – R20 follow-up: ClientFeature values of the latest authenticated request.
            'client_features' => 'array',
            'client_features_at' => 'datetime',
            // VALIDATION_PLAN §4.1 (David 2026-11-21): when the parent answered »Kje ste izvedeli za PetPrep?«.
            'acquisition_recorded_at' => 'datetime',
            // M6-S20: the parent switched the service e-mails (trial, inactivity, certificate) off.
            'lifecycle_emails_off_at' => 'datetime',
        ];
    }

    /**
     * M5-R14 – R20 follow-up: the user's app build declared $feature on its
     * latest authenticated request (`X-PetPrep-Features`, RecordClientFeatures).
     */
    public function appSupports(ClientFeature $feature): bool
    {
        return in_array($feature->value, (array) ($this->client_features ?? []), true);
    }

    // ──────────────────────────────────────────────────────────────
    //  Relationships
    // ──────────────────────────────────────────────────────────────

    /**
     * The family this user belongs to (M2-01; at most one).
     */
    public function family(): HasOneThrough
    {
        return $this->hasOneThrough(Family::class, FamilyMember::class, 'user_id', 'id', 'id', 'family_id');
    }

    public function familyMembership(): HasOne
    {
        return $this->hasOne(FamilyMember::class);
    }

    /**
     * Google / Apple identities linked to this parent (M2-10c).
     */
    public function socialAccounts(): HasMany
    {
        return $this->hasMany(UserSocialAccount::class);
    }

    /**
     * Providers linked to this account (M2-10c), sorted, without duplicates.
     *
     * @return list<'google'|'apple'>
     */
    public function linkedProviders(): array
    {
        return $this->socialAccounts()->get(['provider'])
            ->map(fn (UserSocialAccount $a): string => $a->provider->value)
            ->unique()->sort()->values()->all();
    }

    /**
     * Does the account have a password (e-mail sign-up / legacy)? Parents
     * created by social sign-in and PIN-only children have none (M2-10c).
     */
    public function hasPassword(): bool
    {
        $hash = $this->getAuthPassword();

        return is_string($hash) && $hash !== '';
    }

    /**
     * Pets this child cares for (pet_caretakers, M2-01). A shared pet has
     * several caretakers; a child has at most one active pet.
     */
    public function caredPets(): BelongsToMany
    {
        return $this->belongsToMany(Pet::class, 'pet_caretakers')
            ->withPivot(['requires_contract', 'pet_is_active'])
            ->withTimestamps();
    }

    /**
     * @deprecated M2-01 — use family(). The parent who paired this child
     * (users.parent_id), kept in sync for old app builds.
     *
     * The parent of this child user (null for parent profiles).
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

    /**
     * @deprecated M2-01 — use family()->children(). Children whose
     * users.parent_id points to this parent (not the second parent's).
     */
    public function children(): HasMany
    {
        return $this->hasMany(User::class, 'parent_id');
    }

    /**
     * @deprecated M2-01 — use caredPets(). Pets whose primary caretaker
     * (pets.user_id) is this child.
     */
    public function pet(): HasMany
    {
        return $this->hasMany(Pet::class);
    }

    /**
     * The active pet for this child user.
     */
    public function activePet(): ?Pet
    {
        return $this->caredPets()->where('pets.is_active', true)->orderByDesc('pets.id')->first();
    }

    /**
     * The pet the child API works on (M1-07): the active pet, otherwise the
     * one the child started caring for last (a game-over pet is inactive but must still be shown
     * with its lock; a child who joined a sibling's older pet after their own went to the memories
     * (M6-C08) sees that pet). Null when the child has never been paired.
     */
    public function currentPet(): ?Pet
    {
        return $this->caredPets()
            ->orderByDesc('pets.is_active')
            ->orderByDesc('pet_caretakers.id')
            ->first();
    }

    /**
     * The quiet hours configuration defined by this parent.
     */
    public function quietHours(): HasOne
    {
        return $this->hasOne(QuietHours::class, 'parent_id');
    }

    // ──────────────────────────────────────────────────────────────
    //  Helpers
    // ──────────────────────────────────────────────────────────────

    /**
     * Canonical form of an e-mail address (M2-10a): trimmed, lower case.
     * New accounts store it; lookups compare against lower(email) so legacy
     * mixed-case rows still match.
     */
    public static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    /**
     * The account with this e-mail address, case-insensitive. An exact
     * match wins should legacy data hold two case variants.
     */
    public static function findByEmail(string $email): ?self
    {
        $normalized = self::normalizeEmail($email);
        if ($normalized === '') {
            return null;
        }

        return self::query()
            ->whereRaw('lower(email) = ?', [$normalized])
            ->orderByRaw('CASE WHEN email = ? THEN 0 ELSE 1 END', [$normalized])
            ->orderBy('id')
            ->first();
    }

    /**
     * Is the address used by another account (case-insensitive; uses the
     * lower(email) index)? $exceptId = the account being edited.
     */
    public static function emailTaken(string $email, ?int $exceptId = null): bool
    {
        $normalized = self::normalizeEmail($email);

        return $normalized !== '' && self::query()
            ->whereRaw('lower(email) = ?', [$normalized])
            ->when($exceptId !== null, fn ($q) => $q->whereKeyNot($exceptId))
            ->exists();
    }

    /**
     * This person's 12 / 24 h clock choice (David 2026-11-16, `users.time_format`):
     * `auto` (follow the phone, default) | `24h` | `12h`. A model loaded
     * without the column (or an unknown value) is `auto`.
     */
    public function timeFormat(): TimeFormat
    {
        $raw = $this->getAttribute('time_format');

        return is_string($raw) ? (TimeFormat::tryFrom($raw) ?? TimeFormat::Auto) : TimeFormat::Auto;
    }

    /**
     * The family's IANA timezone (families.timezone, M2-01; before that the
     * parent's users.timezone). Every wall-clock rule (quiet hours, local
     * midnight, dashboard days) is evaluated in it; timestamps are stored in
     * UTC. Falls back to the legacy columns for a user without a family.
     */
    public function familyTimezone(): string
    {
        if ($this->family?->timezone) {
            return $this->family->timezone;
        }

        if ($this->isChild() && $this->parent_id !== null) {
            return $this->parent?->timezone ?? self::DEFAULT_TIMEZONE;
        }

        return $this->timezone ?? self::DEFAULT_TIMEZONE;
    }

    /**
     * Determine if the user is a parent.
     */
    public function isParent(): bool
    {
        return $this->role === UserRole::Parent;
    }

    /**
     * Determine if the user is a child.
     */
    public function isChild(): bool
    {
        return $this->role === UserRole::Child;
    }

    /**
     * Determine if the user is a superadmin (Filament admin panel access).
     */
    public function isSuperadmin(): bool
    {
        return $this->is_superadmin === true;
    }

    /**
     * FilamentUser: Determine if the user can access the admin panel.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isSuperadmin();
    }

    /**
     * Check if the current pairing PIN is valid (not expired).
     */
    public function hasValidPairingPin(): bool
    {
        return $this->pairing_pin !== null
            && $this->pin_expires_at !== null
            && $this->pin_expires_at->isFuture();
    }
}
