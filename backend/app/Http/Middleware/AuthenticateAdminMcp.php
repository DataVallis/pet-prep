<?php

namespace App\Http\Middleware;

use App\Models\AdminMcpCall;
use App\Models\AdminMcpToken;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin MCP server (David 2026-12-08): a request must carry a usable personal
 * token of a superadmin — `Authorization: Bearer ppmcp_…` or `X-Api-Key: ppmcp_…`
 * (never in the URL). 404 when the server is switched off (ADMIN_MCP_ENABLED).
 * A refused request answers 401 and is written to the audit log (outcome denied,
 * at most one row per IP per minute). A browser Origin other than Claude's is
 * refused (403, DNS-rebinding guard of the MCP spec). Per token at most
 * `admin_mcp.per_minute` requests a minute (429), on top of the per-IP throttle.
 */
class AuthenticateAdminMcp
{
    /** Browser origins allowed to call /mcp (server-to-server calls send no Origin). */
    public const ALLOWED_ORIGINS = ['https://claude.ai', 'https://claude.com'];

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless((bool) config('admin_mcp.enabled'), 404);

        $origin = $request->headers->get('Origin');
        if (is_string($origin) && $origin !== '' && ! in_array(rtrim($origin, '/'), self::ALLOWED_ORIGINS, true)) {
            return $this->refuse(403, 'Origin not allowed.');
        }

        $plain = $request->bearerToken() ?? $request->header('X-Api-Key');
        $token = is_string($plain) && $plain !== '' ? AdminMcpToken::findUsable($plain) : null;

        if ($token === null) {
            $this->recordDenied($request, $plain === null || $plain === '' ? 'no token' : 'unknown, expired or revoked token');

            return $this->refuse(401, 'Unauthorized: a valid PetPrep admin MCP token is required.', ['WWW-Authenticate' => 'Bearer realm="petprep-admin-mcp"']);
        }

        $key = 'admin-mcp-token:'.$token->id;
        if (! app()->environment('testing') && RateLimiter::tooManyAttempts($key, (int) config('admin_mcp.per_minute', 120))) {
            return $this->refuse(429, 'Too many requests for this token; try again in a minute.', ['Retry-After' => (string) RateLimiter::availableIn($key)]);
        }
        RateLimiter::hit($key, 60);

        $token->touchUsage($request->ip());
        $request->attributes->set('admin_mcp_token', $token);

        return $next($request);
    }

    /**
     * @param  array<string, string>  $headers
     */
    private function refuse(int $status, string $message, array $headers = []): JsonResponse
    {
        return response()->json([
            'jsonrpc' => '2.0',
            'id' => null,
            'error' => ['code' => -32001, 'message' => $message],
        ], $status, $headers);
    }

    /** One `denied` audit row per IP per minute — scanners must not flood the table. */
    private function recordDenied(Request $request, string $reason): void
    {
        if (! Cache::add('admin-mcp-denied:'.$request->ip(), 1, 60)) {
            return;
        }

        $method = $request->input('method');
        AdminMcpCall::query()->create([
            'method' => mb_substr(is_string($method) ? $method : $request->method(), 0, 60),
            'outcome' => AdminMcpCall::DENIED,
            'error' => $reason,
            'ip' => $request->ip(),
            'created_at' => Carbon::now(),
        ]);
    }
}
