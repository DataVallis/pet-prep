<?php

namespace App\Console\Commands;

use App\Models\AdminMcpCall;
use App\Models\AdminMcpToken;
use Illuminate\Console\Command;

/**
 * Daily cleanup (admin MCP server, David 2026-12-08): audit rows older than
 * `admin_mcp.call_retention_days` and tokens expired or revoked more than that
 * long ago.
 */
class PruneAdminMcpCallsCommand extends Command
{
    protected $signature = 'admin-mcp:prune';

    protected $description = 'Delete old admin MCP audit rows and long-dead MCP tokens';

    public function handle(): int
    {
        $cutoff = now()->subDays((int) config('admin_mcp.call_retention_days', 90));

        $calls = AdminMcpCall::query()->where('created_at', '<', $cutoff)->delete();
        $tokens = AdminMcpToken::query()
            ->where(fn ($q) => $q->where('expires_at', '<', $cutoff)->orWhere('revoked_at', '<', $cutoff))
            ->delete();

        $this->info("Pruned {$calls} admin MCP call(s) and {$tokens} token(s).");

        return self::SUCCESS;
    }
}
