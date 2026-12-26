<?php

namespace App\Services\AdminMcp;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use stdClass;
use Throwable;

/**
 * The admin MCP server (David 2026-12-08): MCP over Streamable HTTP, stateless,
 * JSON responses only (no SSE, no sessions). Methods: initialize, ping,
 * tools/list, tools/call. Every tool is read-only. See docs/engineering/ADMIN_MCP.md.
 */
class AdminMcpServer
{
    /** Newest first; an unknown client version gets the newest. */
    public const PROTOCOL_VERSIONS = ['2025-11-25', '2025-06-18', '2025-03-26', '2024-11-05'];

    /** @var list<class-string<AdminMcpTool>> */
    public const TOOLS = [
        Tools\SystemHealthTool::class,
        Tools\ListErrorsTool::class,
        Tools\GetErrorTool::class,
        Tools\ListFailedJobsTool::class,
        Tools\GetFailedJobTool::class,
        Tools\ListAppErrorsTool::class,
        Tools\ReadLogTool::class,
        Tools\PlatformStatsTool::class,
        Tools\ListFamiliesTool::class,
        Tools\GetFamilyTool::class,
        Tools\FindUserTool::class,
        Tools\ListPetsTool::class,
        Tools\GetPetTool::class,
        Tools\AiMediaTool::class,
        Tools\WebAnalyticsReportTool::class,
        Tools\WebAnalyticsRealtimeTool::class,
    ];

    /** @var array<string, AdminMcpTool>|null */
    private ?array $tools = null;

    /**
     * @return array<string, AdminMcpTool>
     */
    public function tools(): array
    {
        if ($this->tools === null) {
            $this->tools = [];
            foreach (self::TOOLS as $class) {
                $tool = app($class);
                $this->tools[$tool->name()] = $tool;
            }
        }

        return $this->tools;
    }

    /**
     * Run one JSON-RPC method and return its `result`.
     *
     * @param  array<string, mixed>  $params
     *
     * @throws McpError
     */
    public function dispatch(string $method, array $params): mixed
    {
        return match ($method) {
            'initialize' => $this->initialize($params),
            'ping' => new stdClass,
            'tools/list' => ['tools' => $this->listTools()],
            'tools/call' => $this->callTool($params),
            default => throw new McpError("Method not found: {$method}", McpError::METHOD_NOT_FOUND),
        };
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private function initialize(array $params): array
    {
        $requested = $params['protocolVersion'] ?? null;

        return [
            'protocolVersion' => in_array($requested, self::PROTOCOL_VERSIONS, true) ? $requested : self::PROTOCOL_VERSIONS[0],
            'capabilities' => ['tools' => ['listChanged' => false]],
            'serverInfo' => [
                'name' => 'petprep-admin',
                'title' => 'PetPrep admin',
                'version' => '1.0.0',
            ],
            'instructions' => implode("\n", [
                'Read-only view of the PetPrep production admin (/admin at api.petprep.si): system health, server errors, failed queue jobs, mobile app errors, the Laravel log, platform / investor numbers, families, users, pets and AI media, plus website visits of petprep.si (Google Analytics).',
                'Nothing here can change data. All times are UTC (ISO 8601) unless a field says otherwise; the admin wall clock is Europe/Ljubljana.',
                'Personal data stays on the server: tools return users by id only (no names, no e-mails; children are minors). Do not try to infer identities; for contact details the admin opens admin_url.',
                'Start with system_health for "is anything wrong?", then list_errors / get_error, list_failed_jobs / get_failed_job, list_app_errors and read_log.',
            ]),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function listTools(): array
    {
        $list = [];
        foreach ($this->tools() as $tool) {
            $list[] = [
                'name' => $tool->name(),
                'title' => $tool->title(),
                'description' => $tool->description(),
                'inputSchema' => $tool->inputSchema(),
                'annotations' => [
                    'title' => $tool->title(),
                    'readOnlyHint' => true,
                    'destructiveHint' => false,
                    'idempotentHint' => true,
                    'openWorldHint' => false,
                ],
            ];
        }

        return $list;
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private function callTool(array $params): array
    {
        $name = $params['name'] ?? null;
        $tool = is_string($name) ? ($this->tools()[$name] ?? null) : null;
        if ($tool === null) {
            throw new McpError('Unknown tool: '.(is_string($name) ? $name : '?'), McpError::INVALID_PARAMS);
        }

        $args = $params['arguments'] ?? [];
        if (! is_array($args)) {
            throw new McpError('arguments must be an object', McpError::INVALID_PARAMS);
        }

        try {
            $valid = Validator::make($args, $tool->rules())->validate();
        } catch (ValidationException $e) {
            return self::errorResult('Invalid arguments: '.implode(' ', $e->validator->errors()->all()));
        }

        try {
            $data = $tool->handle($valid);
        } catch (ToolFailure $e) {
            return self::errorResult($e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return self::errorResult('The tool failed on the server ('.class_basename($e).'). It was recorded in System health.');
        }

        return [
            'content' => [[
                'type' => 'text',
                'text' => (string) json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR),
            ]],
            'isError' => false,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function errorResult(string $message): array
    {
        return ['content' => [['type' => 'text', 'text' => $message]], 'isError' => true];
    }
}
