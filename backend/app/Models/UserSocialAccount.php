<?php

namespace App\Models;

use App\Enums\SocialProvider;
use App\Services\Auth\SocialIdentity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A Google / Apple identity linked to a parent (M2-10c).
 *
 * @property int $id
 * @property int $user_id
 * @property SocialProvider $provider
 * @property string $subject
 * @property string|null $email
 * @property string|null $transfer_sub Apple app transfer: id issued for the recipient team (IOS_APP_TRANSFER A4)
 * @property string|null $transfer_team_id the recipient team the transfer_sub was issued for
 * @property Carbon|null $transfer_sub_fetched_at
 * @property string|null $legacy_subject the old team's `sub`, kept after the migration (C3)
 * @property Carbon|null $migrated_at when `subject` switched to the new team's `sub`
 */
class UserSocialAccount extends Model
{
    protected $fillable = [
        'user_id', 'provider', 'subject', 'email',
        'transfer_sub', 'transfer_team_id', 'transfer_sub_fetched_at', 'legacy_subject', 'migrated_at',
    ];

    protected function casts(): array
    {
        return [
            'provider' => SocialProvider::class,
            'transfer_sub_fetched_at' => 'datetime',
            'migrated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The link of a verified identity: by `sub`, else — Apple, after an app transfer to another
     * team, before `apple:transfer-complete` ran — by the token's `transfer_sub` claim matched to
     * the one stored by `apple:transfer-prepare` (IOS_APP_TRANSFER.md A4 / C3).
     */
    public static function findForIdentity(SocialIdentity $identity, ?int $userId = null): ?self
    {
        $query = static::query()->where('provider', $identity->provider->value)
            ->when($userId !== null, fn ($q) => $q->where('user_id', $userId));

        $bySubject = (clone $query)->where('subject', $identity->subject)->first();
        if ($bySubject !== null || $identity->transferSubject === null || $identity->provider !== SocialProvider::Apple) {
            return $bySubject;
        }

        return $query->where('transfer_sub', $identity->transferSubject)->first();
    }

    /**
     * Switch a link found through `transfer_sub` to the new team's `sub` (keeps the old one).
     * No-op when the subject already matches.
     */
    public function adoptSubject(string $subject): void
    {
        if ($this->subject === $subject) {
            return;
        }
        $this->forceFill([
            'legacy_subject' => $this->legacy_subject ?? $this->subject,
            'subject' => $subject,
            'migrated_at' => now(),
        ])->save();
    }
}
