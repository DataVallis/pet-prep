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
  header (`static_headers`, all plans — checked 2026-12-08 in
  https://claude.com/docs/connectors/building/authentication, »Static credentials in
  request headers«: `authorization` / `x-api-key` work, never a query parameter); OAuth would need our own authorization server (DCR / CIMD,
  consent page). The token is revocable, expires, is tied to one superadmin and every use
  is audited. OAuth can replace it later without changing the tools.
- Rate limits: `admin-mcp` 120 requests / minute per client IP (before the token check)
  and 120 / minute per token (429 with `Retry-After`).
- A browser `Origin` other than `https://claude.ai` / `https://claude.com` → 403
  (DNS-rebinding guard of the MCP spec; server-to-server calls send no Origin).
- Creating a token in /admin asks for the superadmin's password again (a token outlives
  the session). Any superadmin sees and can revoke every superadmin's tokens.
- Kill switch: `ADMIN_MCP_ENABLED=false` → 404 for everyone (tokens stay).

## Audit log

`admin_mcp_calls`: every request with an id (method, tool, arguments ≤ 2 KB, outcome
`ok` / `error` / `denied`, error text, duration, IP, token, user) and refused requests
(`denied`, no / unknown token — at most one row per IP per minute). A looked-up e-mail
(`find_user`) is stored only as its domain (`…@example.com`). The latest 50 rows are on the MCP access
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
| `web_analytics_report` | Google Analytics 4 of petprep.si for a period: sessions / users / events by country, source, campaign (utm), page, device, event; filters on countries, events, source, campaign, page |
| `web_analytics_realtime` | The same property, last 30 minutes: active users, page views, events by country, device, page title, event (Google gives no source / campaign here) |
| `ai_media` | `pet_media` + `item_media` by status, stuck pending / running rows, latest failures, needs review, AI spend this month / today by purpose |

## Data rules

- **Users only by id** (QA #1819, David's rule »no child PII to third parties«, and parent
  data would make Anthropic a new processor): a child is id, role, parent id and dates; a
  parent adds e-mail verification, sign-in providers and time zone — **never a name or
  e-mail** of anyone. `find_user` finds a parent by e-mail (the caller already knows it)
  and refuses a child's. For contact details the admin opens `admin_url`.
- Free text (failed-job traces, log entries, AI media errors) goes through
  `BaseTool::redact()`: the SQL of a QueryException (Laravel inlines the bindings
  unquoted) from `SQL: ` to the line end, Postgres `DETAIL:` / `Key (…)=(…)`, e-mails and
  tokens. Server / app error rows are already scrubbed when they are written.
- Never returned: passwords, 2FA secrets, recovery codes, Sanctum / MCP tokens, pairing
  PINs, RevenueCat ids, queued job payloads, `.env` values.
- Pet names are the parent's label (not a child's data) and are returned.
- Nothing is written except `admin_mcp_tokens.last_used_*` and `admin_mcp_calls`.
- Adding a write tool (retry a job, resolve an error …) needs David's explicit OK and a
  `destructiveHint` / confirmation design first.

## Google Analytics (M5-13, David 2026-12-26)

Why here and not Google's own MCP server: that one runs on a personal computer, so cloud
sessions cannot use it. The two `web_analytics_*` tools call the **GA4 Data API v1beta**
(`Services\Analytics\GoogleAnalyticsClient`, own code, no Google package) as a service
account with the scope `analytics.readonly`. The access token is cached encrypted for 50 min.

- **Env:** `GOOGLE_ANALYTICS_PROPERTY_ID` (digits, not the `G-…` measurement ID) and
  `GOOGLE_ANALYTICS_CREDENTIALS` (base64 of the JSON key file, secret). Either one missing →
  the tools answer »not configured«; nothing else changes.
- **Data:** totals only. Fields are a fixed list; city, full URL and user-level fields are left
  out on purpose. No visitor can be identified.
- **What the numbers miss:** visitors who refuse analytics cookies; installs and purchases
  in the app. Today and yesterday can be incomplete.
- `customEvent:store` / `section` / `item_id` / `placement` work only after the parameter is
  registered in GA4 (Admin → Custom definitions). Without it use `eventName`, or
  `linkDomain` for outgoing clicks.

Setup (once):

1. https://console.cloud.google.com → choose the project → **APIs & Services → Library** →
   **Google Analytics Data API** → **Enable**.
2. **IAM & Admin → Service Accounts → Create service account**, name `petprep-analytics`, no
   project roles → **Done**. Open it → **Keys → Add key → Create new key → JSON** (downloads a file).
3. https://analytics.google.com → the property with the stream `G-CGSBN9N46F` → **Admin →
   Property access management → + → Add users** → the service account's e-mail → role **Viewer**.
   »This email doesn't match a Google Account« for a new service account is a Google bug (since
   April 2026; seen 2026-12-26). Way around it: Google's API page for
   `properties.accessBindings.create` (v1alpha) → **APIs Explorer**, `parent` =
   `properties/<ID>`, body `{"user": "<e-mail>", "roles": ["predefinedRoles/viewer"]}` →
   **Execute**, signed in as an Analytics administrator (David does it) → answer 200.
   The numeric property ID is in **Admin → Property details**.
4. On the Mac (the key never goes into a chat; replace the file name and the ID):
   ```bash
   { printf '\nGOOGLE_ANALYTICS_PROPERTY_ID=<ID>\nGOOGLE_ANALYTICS_CREDENTIALS='; base64 -i ~/Downloads/<key>.json | tr -d '\n'; echo; } | ssh -i ~/.ssh/petprep_deploy_key deploy@138.199.172.97 'cat >> /opt/petprep/.env'
   ```
   Then delete the file. The next production deploy recreates the containers with the values.
5. Stop access: remove the user in GA4, or delete the key in Google Cloud.

## Connect Claude

1. /admin → **System → MCP access** → **New token** → copy it.
2. claude.ai → **Settings → Connectors → Add custom connector**: name *PetPrep admin*,
   URL `https://api.petprep.si/mcp`; under advanced / authentication choose a **request
   header** `Authorization` with value `Bearer ppmcp_…`.
3. Claude Code: `claude mcp add --transport http petprep-admin https://api.petprep.si/mcp --header "Authorization: Bearer ppmcp_…"`.
4. Lost / leaked token → **Revoke** on the same page (immediate).

Tests: `tests/Feature/AdminMcpTest.php`, `tests/Feature/AdminMcpWebAnalyticsTest.php`.
