<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One call with the phone receptionist (M6-A05), only its length. Written only by RealPet\CallMinutesService.
 *
 * @property int $id
 * @property int $family_id
 * @property string $external_id the call's id at the phone provider
 * @property int $max_seconds the balance when it started, capped
 * @property list<array{grant_id: int, seconds: int}> $reserved
 * @property int|null $seconds
 * @property int $charged_seconds
 * @property Carbon $started_at
 * @property Carbon|null $ended_at
 */
class RealPetCall extends Model
{
    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['family_id', 'external_id', 'max_seconds', 'reserved', 'seconds', 'charged_seconds', 'started_at', 'ended_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['max_seconds' => 'integer', 'reserved' => 'array', 'seconds' => 'integer', 'charged_seconds' => 'integer', 'started_at' => 'datetime', 'ended_at' => 'datetime'];
    }
}
