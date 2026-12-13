<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A daily task ticked for one family day (M6-P02); unique per task and day.
 *
 * @property int $id
 * @property int $task_id
 * @property Carbon $local_date
 * @property int|null $user_id
 * @property Carbon $checked_at
 */
class RealPetTaskCheck extends Model
{
    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['task_id', 'local_date', 'user_id', 'checked_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'local_date' => 'date:Y-m-d',
            'checked_at' => 'datetime',
        ];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(RealPetTask::class, 'task_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
