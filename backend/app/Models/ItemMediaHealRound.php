<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One later automatic round of given-up item content — written only by Media\ItemMediaHealer.
 *
 * @property int $id
 * @property int|null $key_image_id
 * @property string $kind the ItemMedia kind that had given up
 * @property string|null $source_path
 * @property float $estimated_cost_usd
 * @property Carbon $created_at
 */
class ItemMediaHealRound extends Model
{
    public const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = ['key_image_id', 'kind', 'source_path', 'estimated_cost_usd'];

    protected function casts(): array
    {
        return ['estimated_cost_usd' => 'float', 'created_at' => 'datetime'];
    }
}
