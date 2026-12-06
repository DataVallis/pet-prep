<?php

namespace App\Models;

use App\Enums\AuthCodePurpose;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One-time e-mail code (M2-10b): e-mail verification or forgotten password. Only an HMAC of
 * the code is stored (`code_hash`); one row per user and purpose — a new code replaces it.
 * Written only by App\Services\Auth\AuthCodeService.
 *
 * @property int $id
 * @property int $user_id
 * @property AuthCodePurpose $purpose
 * @property string $email
 * @property string $code_hash
 * @property int $attempts
 * @property Carbon $expires_at
 * @property Carbon|null $consumed_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class AuthCode extends Model
{
    /** @var list<string> */
    protected $fillable = ['user_id', 'purpose', 'email', 'code_hash', 'attempts', 'expires_at', 'consumed_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'purpose' => AuthCodePurpose::class,
            'attempts' => 'integer',
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Still usable: not used, not expired, wrong tries left. */
    public function isLive(): bool
    {
        return $this->consumed_at === null
            && $this->expires_at->isFuture()
            && $this->attempts < (int) config('auth.codes.max_attempts', 5);
    }
}
