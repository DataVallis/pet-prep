<?php

namespace App\Models;

use App\Enums\RecoveryCause;
use App\Enums\RecoveryPartStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * The recovery of one illness (M6-V01, VET_RECOVERY_SPEC): vet lesson (per
 * child), vet's task and medicine (shared), 3 points each. Written only by
 * VetRecoveryService.
 *
 * @property int $id
 * @property int $pet_id
 * @property Carbon $illness_started_at
 * @property RecoveryCause $cause
 * @property Carbon|null $returned_at
 * @property Carbon|null $days_from
 * @property Carbon|null $days_to
 * @property RecoveryPartStatus $task_status
 * @property RecoveryPartStatus $rehab_status
 */
class PetRecovery extends Model
{
    /** @var list<string> */
    protected $fillable = ['pet_id', 'illness_started_at', 'cause', 'returned_at', 'days_from', 'days_to', 'task_status', 'rehab_status', 'task_progress_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'illness_started_at' => 'datetime',
            'cause' => RecoveryCause::class,
            'returned_at' => 'datetime',
            'days_from' => 'date:Y-m-d',
            'days_to' => 'date:Y-m-d',
            'task_status' => RecoveryPartStatus::class,
            'rehab_status' => RecoveryPartStatus::class,
            'task_progress_at' => 'datetime',
        ];
    }

    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(PetRecoveryLesson::class, 'recovery_id');
    }

    public function doses(): HasMany
    {
        return $this->hasMany(PetRecoveryDose::class, 'recovery_id')->orderBy('slot');
    }

    public function isOpen(): bool
    {
        return $this->task_status->isOpen() || $this->rehab_status->isOpen();
    }
}
