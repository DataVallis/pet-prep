<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One surprise situation shown to one child (M6-N02). `option_order` = shown position → index in
 * config/situations.php `options` (0 = right); never sent to the app before the answer.
 *
 * @property int $id
 * @property int $pet_id
 * @property int $user_id
 * @property string $situation_key
 * @property list<int> $option_order
 * @property Carbon $shown_at
 * @property Carbon|null $answered_at
 * @property int|null $choice
 * @property bool|null $correct
 */
class PetSituation extends Model
{
    /** @var list<string> */
    protected $fillable = ['pet_id', 'user_id', 'situation_key', 'option_order', 'shown_at', 'answered_at', 'choice', 'correct'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'option_order' => 'array',
            'shown_at' => 'datetime',
            'answered_at' => 'datetime',
            'choice' => 'integer',
            'correct' => 'boolean',
        ];
    }
}
