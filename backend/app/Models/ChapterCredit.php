<?php

namespace App\Models;

use App\Enums\ChallengeCreditRevokeReason;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One purchased chapter (CHAPTERS_SPEC §2.2): created by a RevenueCat purchase of a chapter
 * product (`services.revenuecat.chapter_products`), owned by the buyer's family, never
 * auto-assigned — the parent starts the chapter for a pet (ChapterService::start()). Written
 * only by ChapterService.
 *
 * @property int $id
 * @property int $family_id
 * @property int $purchase_event_id
 * @property string $product_id
 * @property int $chapter
 * @property string|null $store
 * @property string|null $environment
 * @property string|null $transaction_id
 * @property Carbon $purchased_at
 * @property int|null $pet_id
 * @property Carbon|null $assigned_at
 * @property string|null $redeem_key
 * @property Carbon|null $revoked_at
 * @property ChallengeCreditRevokeReason|null $revoke_reason
 * @property string|null $revoke_event_id
 * @property Carbon|null $transferred_at
 * @property int|null $transferred_from_family_id
 */
class ChapterCredit extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'family_id', 'purchase_event_id', 'product_id', 'chapter', 'store', 'environment', 'transaction_id', 'purchased_at',
        'pet_id', 'assigned_at', 'redeem_key', 'revoked_at', 'revoke_reason', 'revoke_event_id',
        'transferred_at', 'transferred_from_family_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'chapter' => 'integer',
            'purchased_at' => 'datetime',
            'assigned_at' => 'datetime',
            'revoked_at' => 'datetime',
            'transferred_at' => 'datetime',
            'revoke_reason' => ChallengeCreditRevokeReason::class,
        ];
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }

    /**
     * Not revoked and not used for a pet yet.
     *
     * @param  Builder<ChapterCredit>  $query
     */
    public function scopeAvailable(Builder $query): void
    {
        $query->whereNull('revoked_at')->whereNull('assigned_at');
    }

    /**
     * @param  Builder<ChapterCredit>  $query
     */
    public function scopeUnrevoked(Builder $query): void
    {
        $query->whereNull('revoked_at');
    }
}
