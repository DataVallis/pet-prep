<?php

use App\Http\Controllers\Admin\AdminMcpController;
use App\Http\Middleware\AuthenticateAdminMcp;
use Illuminate\Support\Facades\Route;

/*
| Admin MCP server (David 2026-12-08) — https://api.petprep.si/mcp. Outside the
| `web` (no session / CSRF) and `api` groups (not in Scramble / schema.ts).
| Throttled per IP before the token check. docs/engineering/ADMIN_MCP.md.
*/
Route::middleware(['throttle:admin-mcp', AuthenticateAdminMcp::class])->group(function () {
    Route::post('mcp', [AdminMcpController::class, 'handle'])->name('admin-mcp');
    Route::match(['get', 'delete'], 'mcp', [AdminMcpController::class, 'notAllowed']);
});
