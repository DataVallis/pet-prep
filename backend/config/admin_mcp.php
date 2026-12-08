<?php

/*
 * Admin MCP server (David 2026-12-08: »dajma naredit mcp za našega admina … da
 * lahko sam hodiš gledat info pa napake«). POST /mcp on the API host, read-only
 * tools for Claude, personal bearer tokens of superadmins (/admin → MCP access).
 * See docs/engineering/ADMIN_MCP.md.
 */
return [
    // Kill switch: false → /mcp answers 404 for everyone (tokens stay stored).
    'enabled' => (bool) env('ADMIN_MCP_ENABLED', true),

    // Default and maximum lifetime of a new token, in days.
    'token_days' => 90,
    'max_token_days' => 365,

    // Audit rows (admin_mcp_calls) older than this are pruned nightly.
    'call_retention_days' => 90,

    // Requests per minute per client IP (every request, authenticated or not).
    'per_minute' => 120,

    // The file the `read_log` tool tails (the default `single` log channel).
    'log_path' => env('ADMIN_MCP_LOG_PATH', storage_path('logs/laravel.log')),
];
