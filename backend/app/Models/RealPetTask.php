<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A daily task of a real pet (M6-P02): a preset `kind` the app translates, or `custom` with
 * the parent's own `title`. Done once per family day (RealPetTaskCheck).
 *
 * @property int $id
 * @property int $real_pet_id
 * @property string $kind
 * @property string|null $title
 * @property int $position
 */
class RealPetTask extends Model
{
    /** @var list<string> */
    protected $fillable = ['real_pet_id', 'kind', 'title', 'position'];

    public function realPet(): BelongsTo
    {
        return $this->belongsTo(RealPet::class);
    }

    public function checks(): HasMany
    {
        return $this->hasMany(RealPetTaskCheck::class, 'task_id');
    }
}
