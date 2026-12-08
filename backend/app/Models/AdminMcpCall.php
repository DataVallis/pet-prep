<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Audit row of one admin MCP request (David 2026-12-08): who (token + user),
 * which JSON-RPC method / tool with which arguments, the outcome and how long it
 * took. Written by AdminMcpController, pruned after
 * `admin_mcp.call_retention_days` (admin-mcp:prune).
 *
 * @property int $id
 * @property int|null $admin_mcp_token_id
 * @property int|null $user_id
 * @property string $method
 * @property string|null $tool
 * @property array<string, mixed>|null $arguments
 * @property string $outcome
 * @property string|null $error
 * @property int $duration_ms
 * @property string|null $ip
 * @property Carbon $created_at
 */
class AdminMcpCall extends Model
{
    public const UPDATED_AT = null;

    public const OK = 'ok';

    public const ERROR = 'error';

    public const DENIED = 'denied';

    /** @var list<string> */
    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'arguments' => 'array',
            'duration_ms' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<AdminMcpToken, $this>
     */
    public function token(): BelongsTo
    {
        return $this->belongsTo(AdminMcpToken::class, 'admin_mcp_token_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
