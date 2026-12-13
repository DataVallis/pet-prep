<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A log entry of a real pet (M6-P02): `weight` (grams), `walk` (minutes) or `health` (a done
 * reminder / vet visit, with a copy of its kind and title).
 *
 * @property int $id
 * @property int $real_pet_id
 * @property string $type weight|walk|health
 * @property Carbon $on_date
 * @property int|null $weight_grams
 * @property int|null $minutes
 * @property int|null $reminder_id
 * @property string|null $kind
 * @property string|null $title
 * @property string|null $note
 * @property int|null $user_id
 */
class RealPetEntry extends Model
{
    /** @var list<string> */
    protected $fillable = ['real_pet_id', 'type', 'on_date', 'weight_grams', 'minutes', 'reminder_id', 'kind', 'title', 'note', 'user_id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'on_date' => 'date:Y-m-d',
            'weight_grams' => 'integer',
            'minutes' => 'integer',
        ];
    }

    public function realPet(): BelongsTo
    {
        return $this->belongsTo(RealPet::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
