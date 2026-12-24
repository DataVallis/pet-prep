<?php

namespace App\Models;

use App\Enums\LifecycleEmailKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A service e-mail decided for one parent (M6-S20): unique per parent + event, no content.
 *
 * @property int $id
 * @property int $user_id
 * @property int $pet_id
 * @property int|null $outbound_email_id null once the queue row was pruned
 * @property LifecycleEmailKind $kind
 * @property string $dedupe_key
 * @property Carbon $created_at
 */
class LifecycleEmail extends Model
{
    public const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = ['user_id', 'pet_id', 'outbound_email_id', 'kind', 'dedupe_key'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['kind' => LifecycleEmailKind::class];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }
}
