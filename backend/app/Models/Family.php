<?php

namespace App\Models;

use App\Enums\FamilyRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * A family (M2-01, ADR-012): several parents, several children, one or more
 * pets. All parents see every child and pet of the family. The family
 * timezone drives every wall-clock rule (quiet hours, midnight, feed windows).
 * Billing (M3-11, PAYMENTS_SPEC P1): the pet is the billing unit — one
 * purchased 12-week challenge per pet. Purchases land as challenge credits
 * of the buyer's family (any parent may assign them to a pet of the family).
 *
 * @property int $id
 * @property string $timezone
 * @property Carbon|null $timezone_changed_at
 * @property bool $is_internal
 */
class Family extends Model
{
    public const DEFAULT_TIMEZONE = 'Europe/Ljubljana';

    /**
     * @var list<string>
     */
    protected $fillable = ['timezone'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            // Last parent change of the family zone (FamilySettingsService, once per 24 h).
            'timezone_changed_at' => 'datetime',
            // Investor statistics (David 2026-12-07): test / internal family, set in /admin.
            'is_internal' => 'boolean',
            // M6-T01 (TRIAL_SPEC T5): the family's one 7-day trial was claimed (never released).
            'trial_claimed_at' => 'datetime',
        ];
    }

    /**
     * Families that count in the investor statistics (David 2026-12-07): not
     * marked internal and without a superadmin member (our own test families).
     *
     * @param  Builder<Family>  $query
     */
    public function scopeCounted(Builder $query): void
    {
        $query->where('families.is_internal', false)
            ->whereNotExists(fn ($q) => $q->selectRaw('1')
                ->from('family_user')
                ->join('users', 'users.id', '=', 'family_user.user_id')
                ->whereColumn('family_user.family_id', 'families.id')
                ->where('users.is_superadmin', true));
    }

    /** Left out of the investor statistics (flag or a superadmin member). */
    public function isInternal(): bool
    {
        return $this->is_internal
            || $this->users()->where('users.is_superadmin', true)->exists();
    }

    public function members(): HasMany
    {
        return $this->hasMany(FamilyMember::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'family_user')->withPivot('role')->withTimestamps();
    }

    public function parents(): BelongsToMany
    {
        return $this->users()->wherePivot('role', FamilyRole::Parent->value)->orderBy('users.id');
    }

    public function children(): BelongsToMany
    {
        return $this->users()->wherePivot('role', FamilyRole::Child->value)->orderBy('users.id');
    }

    public function pets(): HasMany
    {
        return $this->hasMany(Pet::class);
    }

    public function quietHours(): HasOne
    {
        return $this->hasOne(QuietHours::class);
    }

    /**
     * Purchased 12-week challenges (M3-11) — written by ChallengeCreditService.
     */
    public function challengeCredits(): HasMany
    {
        return $this->hasMany(ChallengeCredit::class);
    }

    public function invites(): HasMany
    {
        return $this->hasMany(FamilyInvite::class);
    }

    public function hasParent(User $user): bool
    {
        return $this->members()
            ->where('user_id', $user->id)
            ->where('role', FamilyRole::Parent->value)
            ->exists();
    }
}
