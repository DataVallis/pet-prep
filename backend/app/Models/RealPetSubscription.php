<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * The family's »Moj pravi ljubljenček« store subscription (M6-P05), as RevenueCat last reported
 * it. One row per family; written only by RealPet\RealPetSubscriptionService.
 *
 * @property int $id
 * @property int $family_id
 * @property string $product_id
 * @property string|null $store
 * @property string|null $environment
 * @property string|null $original_transaction_id
 * @property Carbon|null $expires_at
 * @property bool $will_renew
 * @property Carbon|null $last_event_at
 * @property string|null $last_event_type
 */
class RealPetSubscription extends Model
{
    /** @var list<string> */
    protected $fillable = ['family_id', 'product_id', 'store', 'environment', 'original_transaction_id', 'expires_at', 'will_renew', 'last_event_at', 'last_event_type'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'will_renew' => 'boolean',
            'last_event_at' => 'datetime',
        ];
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function isActive(?Carbon $now = null): bool
    {
        return $this->expires_at !== null && $this->expires_at->greaterThan($now ?? now());
    }
}
