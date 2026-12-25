<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * The family's real pet (M6-P02 »Moj pravi ljubljenček«, PHASE2_SPEC §6). Not a game pet: no
 * decay, no media, no Care Score. Written only by RealPet\RealPetService.
 *
 * @property int $id
 * @property int $family_id
 * @property string $species dog|cat
 * @property string $name
 * @property string|null $breed_slug
 * @property string|null $breed_name
 * @property Carbon|null $birth_date
 * @property string|null $sex male|female
 * @property Carbon|null $arrived_on
 * @property int|null $from_pet_id
 * @property bool $reminders_enabled M6-P04: the parents' push reminders for this pet (default on)
 * @property Carbon|null $health_push_on M6-P04: the family day the health push was decided for
 * @property Carbon|null $streak_push_on M6-P04: the family day the streak push was decided for
 * @property string|null $vet_name M6-A01: the pet's own vet (shown in an emergency)
 * @property string|null $vet_phone
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class RealPet extends Model
{
    /** @var array<string, mixed> the DB default, so a fresh model says the same before a refresh */
    protected $attributes = ['reminders_enabled' => true];

    /** @var list<string> */
    protected $fillable = ['family_id', 'species', 'name', 'breed_slug', 'breed_name', 'birth_date', 'sex', 'arrived_on', 'from_pet_id', 'reminders_enabled', 'vet_name', 'vet_phone'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date:Y-m-d',
            'arrived_on' => 'date:Y-m-d',
            'reminders_enabled' => 'boolean',
            'health_push_on' => 'date:Y-m-d',
            'streak_push_on' => 'date:Y-m-d',
        ];
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(RealPetTask::class)->orderBy('position')->orderBy('id');
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(RealPetReminder::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(RealPetEntry::class);
    }
}
