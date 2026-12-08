<?php

namespace App\Models;

use App\Enums\MedicineForm;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One planned medicine dose of a recovery (M6-V01): given inside
 * [opens_at, closes_at), or excused (hard stop / payment lock in its window).
 *
 * @property int $id
 * @property int $recovery_id
 * @property int $slot
 * @property MedicineForm $form
 * @property Carbon $opens_at
 * @property Carbon $closes_at
 * @property Carbon|null $given_at
 * @property int|null $given_by
 * @property bool $excused
 * @property bool $push_decided
 */
class PetRecoveryDose extends Model
{
    /** @var list<string> */
    protected $fillable = ['recovery_id', 'slot', 'form', 'opens_at', 'closes_at', 'given_at', 'given_by', 'excused', 'push_decided'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'slot' => 'integer',
            'form' => MedicineForm::class,
            'opens_at' => 'datetime',
            'closes_at' => 'datetime',
            'given_at' => 'datetime',
            'excused' => 'boolean',
            'push_decided' => 'boolean',
        ];
    }

    public function recovery(): BelongsTo
    {
        return $this->belongsTo(PetRecovery::class, 'recovery_id');
    }

    public function isDone(): bool
    {
        return $this->given_at !== null || $this->excused;
    }

    public function isOpenAt(\DateTimeInterface $at): bool
    {
        return ! $this->isDone() && $this->opens_at->lessThanOrEqualTo($at) && $this->closes_at->greaterThan($at);
    }
}
