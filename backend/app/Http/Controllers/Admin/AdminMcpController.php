<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminMcpCall;
use App\Models\AdminMcpToken;
use App\Services\AdminMcp\AdminMcpServer;
use App\Services\AdminMcp\McpError;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * POST /mcp — the admin MCP server's Streamable HTTP endpoint (David 2026-12-08).
 * Stateless: one JSON-RPC message in, one JSON response out (no SSE stream, no
 * session id). Notifications get 202. GET / DELETE → 405. Every request with an
 * id is written to admin_mcp_calls (method, tool, arguments, outcome, duration).
 */
class AdminMcpController extends Controller
{
    public function __construct(private readonly AdminMcpServer $server) {}

    public function handle(Request $request): JsonResponse|Response
    {
        $message = json_decode($request->getContent(), true);

        if (! is_array($message)) {
            return $this->error(null, McpError::PARSE_ERROR, 'Parse error: the body must be one JSON-RPC message.');
        }
        if (array_is_list($message)) {
            return $this->error(null, McpError::INVALID_REQUEST, 'Batches are not supported.');
        }

        $id = $message['id'] ?? null;
        $method = $message['method'] ?? null;

        // A notification or a response from the client (no id): nothing to answer.
        if (! array_key_exists('id', $message)) {
            return response()->noContent(202);
        }
        if (($message['jsonrpc'] ?? null) !== '2.0' || ! is_string($method) || ! (is_string($id) || is_int($id))) {
            return $this->error(is_string($id) || is_int($id) ? $id : null, McpError::INVALID_REQUEST, 'Invalid request.');
        }

        $params = $message['params'] ?? [];
        $params = is_array($params) ? $params : [];
        $started = microtime(true);
        $outcome = AdminMcpCall::OK;
        $errorText = null;

        try {
            $result = $this->server->dispatch($method, $params);
            if (is_array($result) && ($result['isError'] ?? false) === true) {
                $outcome = AdminMcpCall::ERROR;
                $errorText = (string) ($result['content'][0]['text'] ?? 'tool error');
            }
            $response = response()->json(['jsonrpc' => '2.0', 'id' => $id, 'result' => $result], 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (McpError $e) {
            $outcome = AdminMcpCall::ERROR;
            $errorText = $e->getMessage();
            $response = $this->error($id, $e->getCode(), $e->getMessage());
        } catch (Throwable $e) {
            report($e);
            $outcome = AdminMcpCall::ERROR;
            $errorText = class_basename($e);
            $response = $this->error($id, McpError::INTERNAL_ERROR, 'Internal error.');
        }

        $this->audit($request, $method, $params, $outcome, $errorText, $started);

        return $response;
    }

    /** GET (server-sent event stream) and DELETE (session end) are not offered. */
    public function notAllowed(): Response
    {
        return response('', 405, ['Allow' => 'POST']);
    }

    /**
     * Arguments as stored in the audit log: bounded (≤ 2 KB) and without a parent's
     * e-mail (`find_user`) — only its domain is kept (QA #1819 m6).
     *
     * @param  array<string, mixed>|null  $arguments
     * @return array<string, mixed>|null
     */
    public static function auditArguments(?array $arguments): ?array
    {
        if ($arguments === null) {
            return null;
        }
        if (isset($arguments['email']) && is_string($arguments['email'])) {
            $at = strrpos($arguments['email'], '@');
            $arguments['email'] = '…'.($at === false ? '' : substr($arguments['email'], $at));
        }

        return strlen((string) json_encode($arguments)) <= 2048 ? $arguments : ['truncated' => true];
    }

    private function error(string|int|null $id, int $code, string $message): JsonResponse
    {
        return response()->json(['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $message]]);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    private function audit(Request $request, string $method, array $params, string $outcome, ?string $error, float $started): void
    {
        /** @var AdminMcpToken|null $token */
        $token = $request->attributes->get('admin_mcp_token');
        $isCall = $method === 'tools/call';
        $arguments = $isCall && is_array($params['arguments'] ?? null) ? $params['arguments'] : null;

        try {
            AdminMcpCall::query()->create([
                'admin_mcp_token_id' => $token?->id,
                'user_id' => $token?->user_id,
                'method' => mb_substr($method, 0, 60),
                'tool' => $isCall && is_string($params['name'] ?? null) ? mb_substr($params['name'], 0, 60) : null,
                'arguments' => self::auditArguments($arguments),
                'outcome' => $outcome,
                'error' => $error === null ? null : mb_substr($error, 0, 255),
                'duration_ms' => (int) round((microtime(true) - $started) * 1000),
                'ip' => $request->ip(),
                'created_at' => Carbon::now(),
            ]);
        } catch (Throwable $e) {
            report($e); // the audit must never break the answer
        }
    }
}
