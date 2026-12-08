<?php

namespace App\Console\Commands;

use App\Models\AdminMcpToken;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Admin MCP server (David 2026-12-08): create or revoke a superadmin's MCP token
 * from the server console. The normal way is /admin → System → MCP access; this
 * is the fallback (and how to revoke every token at once).
 */
class AdminMcpTokenCommand extends Command
{
    protected $signature = 'admin:mcp-token {email : Superadmin e-mail}
        {--name=Claude : Label shown in /admin}
        {--days= : Lifetime in days (default config admin_mcp.token_days)}
        {--revoke-all : Revoke every active token of this superadmin instead}';

    protected $description = 'Create (or revoke all) admin MCP tokens of a superadmin';

    public function handle(): int
    {
        $email = User::normalizeEmail((string) $this->argument('email'));
        $user = User::whereRaw('lower(email) = ?', [$email])->where('is_superadmin', true)->first();
        if ($user === null) {
            $this->error("No superadmin {$email}.");

            return self::FAILURE;
        }

        if ((bool) $this->option('revoke-all')) {
            $count = 0;
            AdminMcpToken::query()->active()->where('user_id', $user->id)->get()
                ->each(function (AdminMcpToken $token) use (&$count): void {
                    $token->revoke();
                    $count++;
                });
            $this->info("Revoked {$count} admin MCP token(s) of {$email}.");

            return self::SUCCESS;
        }

        $days = $this->option('days') !== null ? (int) $this->option('days') : (int) config('admin_mcp.token_days', 90);
        ['token' => $token, 'plain' => $plain] = AdminMcpToken::issue($user, (string) $this->option('name'), $days);

        $this->info("Token #{$token->id} »{$token->name}« valid until {$token->expires_at->toDateString()}. Shown only now:");
        $this->line($plain);

        return self::SUCCESS;
    }
}
