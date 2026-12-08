# Admin MCP server (`/mcp`)

*David 2026-12-08: »dajma naredit mcp za našega admina … da boš mel ti tudi admin dostop, da lahko sam hodiš gledat info pa napake«.*

Claude (claude.ai, Claude Code, project threads) reads the production admin itself —
system health, server and app errors, failed jobs, the Laravel log, platform /
investor numbers, families, users, pets and AI media — through a remote MCP server
on the API host. Cloud sessions cannot SSH to the server; this is the read-only
window instead.

## Endpoint and protocol

- `POST https://api.petprep.si/mcp` — MCP **Streamable HTTP**, stateless: one JSON-RPC
  message in, one `application/json` answer out. No SSE stream, no `Mcp-Session-Id`,
  no batches. `GET` / `DELETE` → 405. Notifications / client responses → 202.
- Methods: `initialize` (echoes a supported `protocolVersion` — 2025-11-25, 2025-06-18,
  2025-03-26, 2024-11-05 — else the newest), `ping`, `tools/list`, `tools/call`.
  Anything else → `-32601`. Unknown tool → `-32602`. Invalid arguments or a failing
  tool → a normal result with `isError: true` (the failure is `report()`ed to System health).
- Code: `routes/mcp.php` (loaded in `bootstrap/app.php` `then:` — outside the `web` and
  `api` groups, so no session / CSRF and not in Scramble / `schema.ts`),
  `Http\Middleware\AuthenticateAdminMcp`, `Http\Controllers\Admin\AdminMcpController`,
  `Services\AdminMcp\AdminMcpServer` (+ `Tools\*`). Config `config/admin_mcp.php`.

## Authentication

- **Personal token of a superadmin**, `ppmcp_` + 48 random characters. Sent as
  `Authorization: Bearer ppmcp_…` (or `X-Api-Key: ppmcp_…`); never accepted in the URL.
- Only the SHA-256 is stored (`admin_mcp_tokens.token_hash`) with a 10-character prefix
  for display. The plain token is shown once.
- A token works only while it is not revoked, not expired (default 90 days, max 365)
  and its owner is still a superadmin. Otherwise 401 with `WWW-Authenticate: Bearer`.
- Created / revoked in **/admin → System → MCP access** (`Filament\Pages\McpAccess`,
  superadmin only, so behind the admin 2FA), or on the server:
  `php artisan admin:mcp-token <email> [--name=] [--days=]` and
  `php artisan admin:mcp-token <email> --revoke-all`.
- Why a static token and not OAuth: claude.ai custom connectors accept a fixed request
  header (`static_headers`); OAuth would need our own authorization server (DCR / CIMD,
  consent page). The token is revocable, expires, is tied to one superadmin and every use
  is audited. OAuth can replace it later without changing the tools.
- Rate limit `admin-mcp`: 120 requests / minute per client IP (before the token check).
- Kill switch: `ADMIN_MCP_ENABLED=false` → 404 for everyone (tokens stay).

## Audit log

`admin_mcp_calls`: every request with an id (method, tool, arguments ≤ 2 KB, outcome
`ok` / `error` / `denied`, error text, duration, IP, token, user) and every refused
request (`denied`, no token / unknown token). The latest 50 rows are on the MCP access
page. `admin-mcp:prune` (daily 03:59 UTC) deletes rows older than 90 days and tokens
expired / revoked more than 90 days ago.

## Tools (all read-only)

| Tool | What it returns |
|---|---|
| `system_health` | The `/admin/system-health` numbers (errors 24 h / 7 d, failed jobs, queue backlog, scheduler heartbeat, stuck ledgers, failed / needs-review / unchecked media, app errors, disk, media storage) + AI budget statuses + last fal balance |
| `list_errors` / `get_error` | `system_errors` (scrubbed at write time) — filter status / hours / source / search; one error with trace, context, hourly occurrences |
| `list_failed_jobs` / `get_failed_job` | `failed_jobs` — job class, queue, scrubbed exception; one job with its stack trace (redacted) and attempts / tries / timeout. **Never the payload** |
| `list_app_errors` | Mobile app error fingerprints in a window, per version / platform / role, latest sample |
| `read_log` | Newest entries of `storage/logs/laravel.log` (last 4 MB at most), filter by level / text; e-mails and tokens redacted |
| `platform_stats` | All rows (test families included) + `InvestorMetrics::totals()` (real families only); optional countries / breeds |
| `list_families` / `get_family` | Families with counts; one family with members, pets, challenge credits |
| `find_user` | A user by id or a parent's e-mail |
| `list_pets` / `get_pet` | Pets with filters; one pet's full game state, plan / payment, media by status, recent activity |
| `ai_media` | `pet_media` + `item_media` by status, stuck pending / running rows, latest failures, needs review, AI spend this month / today by purpose |

## Data rules

- **Children are minors:** a child is returned as id, role, parent id and dates only — never
  a name, e-mail or birth year. `find_user` refuses a child's e-mail.
- Parents: name, e-mail, verification, providers (what /admin shows, for support).
- Never returned: passwords, 2FA secrets, recovery codes, Sanctum / MCP tokens, pairing
  PINs, RevenueCat ids, queued job payloads, `.env` values.
- Pet names are the parent's label (not a child's data) and are returned.
- Nothing is written except `admin_mcp_tokens.last_used_*` and `admin_mcp_calls`.
- Adding a write tool (retry a job, resolve an error …) needs David's explicit OK and a
  `destructiveHint` / confirmation design first.

## Connect Claude

1. /admin → **System → MCP access** → **New token** → copy it.
2. claude.ai → **Settings → Connectors → Add custom connector**: name *PetPrep admin*,
   URL `https://api.petprep.si/mcp`; under advanced / authentication choose a **request
   header** `Authorization` with value `Bearer ppmcp_…`.
3. Claude Code: `claude mcp add --transport http petprep-admin https://api.petprep.si/mcp --header "Authorization: Bearer ppmcp_…"`.
4. Lost / leaked token → **Revoke** on the same page (immediate).

Tests: `tests/Feature/AdminMcpTest.php`.
