<?php

namespace App\Services\AdminMcp;

/**
 * One read-only tool of the admin MCP server. `handle()` gets arguments that
 * already passed `rules()` and returns plain data (sent to Claude as JSON).
 * Tools never change anything and never return secrets, tokens, passwords or a
 * child's name / e-mail (docs/engineering/ADMIN_MCP.md §Data rules).
 */
interface AdminMcpTool
{
    public function name(): string;

    public function title(): string;

    public function description(): string;

    /**
     * JSON Schema of the arguments (an object schema).
     *
     * @return array<string, mixed>
     */
    public function inputSchema(): array;

    /**
     * Laravel validation rules for the same arguments.
     *
     * @return array<string, mixed>
     */
    public function rules(): array;

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    public function handle(array $args): array;
}
