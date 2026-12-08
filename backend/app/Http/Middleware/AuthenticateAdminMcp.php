<?php

namespace App\Http\Middleware;

use App\Models\AdminMcpCall;
use App\Models\AdminMcpToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin MCP server (David 2026-12-08): a request must carry a usable personal
 * token of a superadmin — `Authorization: Bearer ppmcp_…` or `X-Api-Key: ppmcp_…`
 * (never in the URL). 404 when the server is switched off (ADMIN_MCP_ENABLED).
 * A refused request answers 401 and is written to the audit log (outcome denied).
 */
class AuthenticateAdminMcp
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless((bool) config('admin_mcp.enabled'), 404);

        $plain = $request->bearerToken() ?? $request->header('X-Api-Key');
        $token = is_string($plain) && $plain !== '' ? AdminMcpToken::findUsable($plain) : null;

        if ($token === null) {
            AdminMcpCall::query()->create([
                'method' => mb_substr((string) $request->input('method', $request->method()), 0, 60),
                'outcome' => AdminMcpCall::DENIED,
                'error' => $plain === null || $plain === '' ? 'no token' : 'unknown, expired or revoked token',
                'ip' => $request->ip(),
                'created_at' => Carbon::now(),
            ]);

            return response()->json([
                'jsonrpc' => '2.0',
                'id' => null,
                'error' => ['code' => -32001, 'message' => 'Unauthorized: a valid PetPrep admin MCP token is required.'],
            ], 401, ['WWW-Authenticate' => 'Bearer realm="petprep-admin-mcp"']);
        }

        $token->touchUsage($request->ip());
        $request->attributes->set('admin_mcp_token', $token);

        return $next($request);
    }
}
