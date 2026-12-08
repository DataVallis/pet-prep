<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A superadmin's personal token for the admin MCP server (POST /mcp, David
 * 2026-12-08). Only the SHA-256 of the token is stored; the plain token is shown
 * once when it is created. A token works only while it is not revoked, not
 * expired and its owner is still a superadmin.
 *
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string $token_hash
 * @property string $token_prefix
 * @property Carbon $expires_at
 * @property Carbon|null $revoked_at
 * @property Carbon|null $last_used_at
 * @property string|null $last_used_ip
 * @property Carbon $created_at
 * @property-read User|null $user
 */
class AdminMcpToken extends Model
{
    public const PREFIX = 'ppmcp_';

    /** @var list<string> */
    protected $guarded = ['id'];

    /** @var list<string> */
    protected $hidden = ['token_hash'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'last_used_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Create a token for `$user`; returns the row and the plain token (shown once).
     *
     * @return array{token: self, plain: string}
     */
    public static function issue(User $user, string $name, int $days): array
    {
        $days = max(1, min($days, (int) config('admin_mcp.max_token_days', 365)));
        $plain = self::PREFIX.Str::random(48);

        $token = self::query()->create([
            'user_id' => $user->id,
            'name' => mb_substr(trim($name) !== '' ? trim($name) : 'Claude', 0, 80),
            'token_hash' => self::hash($plain),
            'token_prefix' => mb_substr($plain, 0, 10),
            'expires_at' => Carbon::now()->addDays($days),
        ]);

        return ['token' => $token, 'plain' => $plain];
    }

    public static function hash(string $plain): string
    {
        return hash('sha256', $plain);
    }

    /** The usable token for a presented plain value, or null. */
    public static function findUsable(string $plain): ?self
    {
        if (! str_starts_with($plain, self::PREFIX) || strlen($plain) > 200) {
            return null;
        }

        $token = self::query()->with('user')->where('token_hash', self::hash($plain))->first();

        return $token !== null && $token->isUsable() ? $token : null;
    }

    public function isUsable(): bool
    {
        return $this->revoked_at === null
            && $this->expires_at->isFuture()
            && $this->user instanceof User
            && $this->user->isSuperadmin();
    }

    /**
     * @param  Builder<AdminMcpToken>  $query
     * @return Builder<AdminMcpToken>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('revoked_at')->where('expires_at', '>', Carbon::now());
    }

    /** Remember the last use, at most one write per minute per token. */
    public function touchUsage(?string $ip): void
    {
        if ($this->last_used_at !== null && $this->last_used_at->gt(Carbon::now()->subMinute()) && $this->last_used_ip === $ip) {
            return;
        }

        $this->forceFill(['last_used_at' => Carbon::now(), 'last_used_ip' => $ip])->saveQuietly();
    }

    public function revoke(): void
    {
        if ($this->revoked_at === null) {
            $this->forceFill(['revoked_at' => Carbon::now()])->save();
        }
    }
}
