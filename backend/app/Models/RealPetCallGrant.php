<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Call minutes a family got (M6-A05): `included` with one paid period of the calls subscription, or
 * `bought` as a pack that never expires. Written only by RealPet\CallMinutesService.
 *
 * @property int $id
 * @property int $family_id
 * @property int|null $user_id the parent who bought it
 * @property 'included'|'bought' $kind
 * @property string $product_id
 * @property string|null $store
 * @property string|null $environment
 * @property string $transaction_id
 * @property int $seconds
 * @property int $used_seconds
 * @property Carbon|null $expires_at
 * @property Carbon|null $revoked_at
 * @property Carbon|null $created_at
 */
class RealPetCallGrant extends Model
{
    public const INCLUDED = 'included';

    public const BOUGHT = 'bought';

    /** @var list<string> */
    protected $fillable = ['family_id', 'user_id', 'kind', 'product_id', 'store', 'environment', 'transaction_id', 'seconds', 'used_seconds', 'expires_at', 'revoked_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['seconds' => 'integer', 'used_seconds' => 'integer', 'expires_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    public function left(): int
    {
        return max(0, $this->seconds - $this->used_seconds);
    }

    /**
     * Not refunded, not empty and not expired at $at; the ones that expire first come first, bought last.
     *
     * @param  Builder<RealPetCallGrant>  $query
     */
    public function scopeUsableAt(Builder $query, Carbon $at): void
    {
        $query->whereNull('revoked_at')->whereColumn('used_seconds', '<', 'seconds')
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', $at))
            ->orderByRaw('expires_at ASC NULLS LAST')->orderBy('id');
    }
}
