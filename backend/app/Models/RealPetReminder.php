<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A health reminder of a real pet (M6-P02): vaccination, parasites, vet check, medication,
 * grooming or other; `next_due_on` moves by `repeat_days` when it is marked done.
 *
 * @property int $id
 * @property int $real_pet_id
 * @property string $kind
 * @property string|null $title
 * @property Carbon|null $next_due_on
 * @property int|null $repeat_days
 * @property string|null $note
 */
class RealPetReminder extends Model
{
    /** @var list<string> */
    protected $fillable = ['real_pet_id', 'kind', 'title', 'next_due_on', 'repeat_days', 'note'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'next_due_on' => 'date:Y-m-d',
            'repeat_days' => 'integer',
        ];
    }

    public function realPet(): BelongsTo
    {
        return $this->belongsTo(RealPet::class);
    }
}
