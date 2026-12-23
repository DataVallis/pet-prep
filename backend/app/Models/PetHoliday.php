<?php

namespace App\Models;

use App\Enums\HolidaySitter;
use App\Enums\HolidayStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * M6-N03: one holiday of a pet with a sitter. Written only by HolidayCareService.
 *
 * @property int $id
 * @property int $pet_id
 * @property int|null $created_by
 * @property string $starts_on pet-local date
 * @property string $ends_on pet-local date, inclusive
 * @property HolidayStatus $status
 * @property bool $paused_pet
 * @property HolidaySitter|null $sitter
 * @property list<string>|null $packed
 * @property int|null $prepared_by
 * @property Carbon|null $prepared_at
 * @property Carbon|null $started_at
 * @property Carbon|null $finished_at
 */
class PetHoliday extends Model
{
    /** @var list<string> */
    protected $fillable = ['pet_id', 'created_by', 'starts_on', 'ends_on', 'status', 'paused_pet', 'sitter', 'packed', 'prepared_by', 'prepared_at', 'started_at', 'finished_at'];

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'planned', 'paused_pet' => false];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => HolidayStatus::class,
            'paused_pet' => 'boolean',
            'sitter' => HolidaySitter::class,
            'packed' => 'array',
            'prepared_at' => 'datetime',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function days(): int
    {
        return (int) CarbonImmutable::parse($this->starts_on)->diffInDays(CarbonImmutable::parse($this->ends_on)) + 1;
    }
}
