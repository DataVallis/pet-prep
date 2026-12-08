<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One child's vet lesson for one recovery (M6-V01). `current` = the running
 * attempt (question ids + option order), never sent to the app as is.
 *
 * @property int $id
 * @property int $recovery_id
 * @property int|null $user_id
 * @property int $attempts
 * @property Carbon|null $last_attempt_at
 * @property array<string, mixed>|null $current
 * @property Carbon|null $passed_at
 */
class PetRecoveryLesson extends Model
{
    /** @var list<string> */
    protected $fillable = ['recovery_id', 'user_id', 'attempts', 'last_attempt_at', 'current', 'passed_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'last_attempt_at' => 'datetime',
            'current' => 'array',
            'passed_at' => 'datetime',
        ];
    }

    public function recovery(): BelongsTo
    {
        return $this->belongsTo(PetRecovery::class, 'recovery_id');
    }
}
