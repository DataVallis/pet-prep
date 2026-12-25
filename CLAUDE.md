# PetPrep — Agent Operating Manual

AI dog simulator that proves (or disproves) a child is ready for a real pet. Parent + child dual-profile mobile app,
Laravel backend, real-time sync. Owner: David Tacer (Data Vallis). The main Claude session acts as **orchestrator**;
specialised subagents live in `.claude/agents/`.

**Language:** code, comments, commits, agent docs → English. Product/business docs and conversation with David → Slovenian.

## Read first (in this order)
1. `HANDOFF.md` — current state, what is broken, what's next. Trust it over older docs.
2. `docs/engineering/ROADMAP.md` — pick tasks by ID (M1-03 …). Don't freelance outside the roadmap without asking.
3. `docs/product/PRODUCT_SPEC.md` — canonical game rules (decay rates, windows, escalation). Code must match it.
4. `docs/engineering/ARCHITECTURE.md` — what exists today (tables, routes, events).
5. `docs/engineering/AUDIT-2026-10-02.md` — known defects; don't rediscover them.

`prompt.md` is the historical build prompt. `docs/source/` are the original docs — background only.
⚠️ The old `HANDOFF` claim "100 % complete" was false; the audit is the truth.
⚠️ **Before telling David something is not done, verify it against the code and GitHub (merged PRs, Actions runs / check-run annotations) — not only the docs** (David 2026-10-24: docs claimed OTA was blocked on `EXPO_TOKEN` while it already ran).

## Monorepo map
- `backend/` — Laravel 12 API, PHP 8.5 (Sail) / 8.3 (CI + production), PostgreSQL 18, Reverb, Sanctum, Filament 3 (`/admin`), Scramble (`/docs/api`), Pest. See `backend/CLAUDE.md`.
- `mobile/` — Expo SDK 57, RN 0.86, React 19, StyleSheet (no NativeWind), Zustand, TanStack Query, EAS (`eas.json`). See `mobile/CLAUDE.md`. Part of this repo since 2026-10-02 (the old `pet-prep-mobile` repo is retired).
- `brand/` — CGP v2 ("Grafit in meta"): logos, app icons (iOS + Android adaptive/monochrome, splash), fonts, colour tokens, voice. Read `brand/README.md` before any UI, icon or marketing work.
- `scripts/` — `generate-api-types.mjs` (OpenAPI → `mobile/src/api/schema.ts`), production deploy/backup/restore scripts.
- `deployment/Caddyfile`, `backend/compose.production.yaml`, `.github/workflows/deploy-production.yml` — production stack.

## Commands
```bash
# backend (Docker via Sail — preferred)
npm run sail:up            # pgsql, redis, mailpit, app on :8000
npm run sail:migrate       # migrate:fresh --seed (dev data only)
npm run sail:test          # Pest
npm run sail:reverb        # websocket :8080
npm run sail:queue
cd backend && ./vendor/bin/sail artisan pets:process-decay   # one game-loop tick
cd backend && ./vendor/bin/sail pint                        # code style
# mobile
cd mobile && yarn install && npx expo start      # yarn 1 is the package manager (M0-05)
cd mobile && yarn test && npx tsc --noEmit
# contract
npm run generate-api-types # backend must be running — CI job »API types« does the same and fails when schema.ts is stale (artifact api-schema = the fresh file)
```
Dev accounts come from `TestUsersSeeder` (`parent@test.com` / `child@test.com`, password `password`). Never seed them in production.

## Definition of done (every task)
1. Behaviour matches `PRODUCT_SPEC.md`; if the spec is ambiguous, ask David — don't invent rules.
2. Tests: Pest feature test for every endpoint/service change; Jest for mobile logic. Time-dependent logic uses `Carbon::setTestNow()` / fake timers.
3. `sail test`, `pint --test`, `npx tsc --noEmit`, `npm test` all green.
4. API changed → regenerate types (`npm run generate-api-types`; without a local backend take the CI artifact `api-schema` — `scripts/ci-api-types.sh`) and update `ARCHITECTURE.md` §3.
5. Tick the task in `ROADMAP.md`, add a dated entry to `HANDOFF.md` (what changed, new debt, next step).
6. Notable progress → entry in `docs/journey/BUILD_LOG.md` (Slovenian; raw material for social, investor, partner and parent content).
7. Any user-visible feature added, changed, removed or verified on a device → update its row in `docs/product/FEATURES.md` (status, roadmap ID, date) in the same PR.
8. **Technical docs gate passed** (Living documentation): every doc describing what changed is updated in this PR, and the PR description lists them under `Docs updated:`.

## Git
- Branch from `main`: `feat/M1-07-child-actions`, `fix/M1-01-decay-rounding`, `chore/…`, `docs/…`.
- Conventional Commits (`feat(backend): add child feed endpoint [M1-07]`). One task per PR.
- Never commit `.env`, keys, `node_modules/`, `vendor/`, IDE files. Never force-push `main`.
- **Pre-production autonomy (David, 2026-10-03):** Claude opens a PR per task, waits for green CI (+ one `qa-reviewer` round only for risky areas — see Speed rules), then **merges it to `main` itself**.
- **Production deploys (David, DEPLOYMENT.md D18 2026-10-14 + D21 2026-10-15 + D24 2026-10-26):** a merge to `main` runs CI only and **deploys nothing**. **Production `api.petprep.si` is deployed automatically every day at 03:17 Europe/Ljubljana** (`.github/workflows/daily-deploy.yml`, only when `main` has new commits and their push CI is green; GitHub may start the scheduled run later) **or manually when David — or Claude on David's explicit request — runs Actions → CI & Deploy → Run workflow on `main` with target `production`** (`gh workflow run deploy-production.yml --ref main -f target=production`). Agents never dispatch a production deploy on their own (unattended breed runs included). A merged change reaches users with the next production deploy — at the latest the next daily run (03:17, OTA follows it).
- CI's single gate is the **`CI OK`** check (no branch protection on this plan — the merge helper waits for it). Bring the PR branch up to date with `main` before CI so `main` can skip re-testing the identical tree (since D29 a push also skips a suite when `main` moved only in paths that suite ignores — the merged PR's green run proves it); "Run workflow" on `main` with target `none` = full test run; with target `production` it **diffs against the last production deploy and reuses CI already green on the identical tree** (no re-test, input `force_tests` to override) and deploys the images CI pushed to GHCR — the server no longer builds them (DEPLOYMENT.md D16, D18, D28). **Since D37 (David 2026-12-05, Actions minutes) a push to `main` runs no suites** — the daily production run tests what is not yet green on its tree; PR CI stays the merge gate.
- Never merge red CI, never force-push `main`, never merge with unresolved review blockers. Delete nothing in production data without David.

## Living documentation (mandatory — "za nazaj se ne bomo spomnili")
> **⛔ Technical documentation gate — EVERY PR, NO EXCEPTIONS (David, 2026-10-21: "tehnična dokumentacija se obvezno skos posodablja, ob vsakem PR, obvezno").**
> Code and its technical docs change in the **same PR**, never "later". Before opening a PR (and again before merging it):
> 1. For every behaviour, rule, limit, constant, endpoint, token/session rule, table, job, flow or name you changed, **search the docs** (`grep -rn` in `docs/`, `HANDOFF.md`, every `CLAUDE.md`, `.claude/agents/`) for places that describe it, and fix every one that is now stale — `ARCHITECTURE.md`, `DIAGRAMS.md`, `PRODUCT_SPEC.md`, `DECISIONS.md`, `FEATURES.md`, `backend/CLAUDE.md` / `mobile/CLAUDE.md`, runbooks, audience docs. Bug fixes count: a fix changes behaviour, so its docs change too.
> 2. The PR description ends with a **`Docs updated:`** list of the files changed, or `Docs: none affected — checked <what you searched>` when truly nothing describes the change.
> 3. A PR whose docs still describe the old behaviour is **not done** and must not be merged; `qa-reviewer` treats stale docs as a blocker.
> 4. After the merge, sync the changed `petprep/*.md` copies in the claude.ai Project.
>
> The Speed rules' "update only the docs whose content really changed" means *no churn* — it never means skipping a doc that is now wrong.

Documentation is written **while** building, not afterwards. From it we will later produce technical docs, guides for parents and kids, investor and partner material, 2-pagers, decks and diagrams. Every PR updates, in the same PR:
1. `docs/engineering/ARCHITECTURE.md` + `docs/engineering/DIAGRAMS.md` (Mermaid) when structure, data, API, events or flows change.
2. `docs/product/DECISIONS.md` — one dated line per decision (who decided, what, why, link to PR). Product rules also go to `PRODUCT_SPEC.md`.
3. `docs/audiences/*` when anything a parent, child, investor or partner would notice changes (features, safety, privacy, pricing, numbers). Facts only; unbuilt things marked *načrt*/*planned*.
4. `docs/journey/BUILD_LOG.md` — dated story entry for every notable change (what · why it matters · how to tell it per audience), with real numbers.
5. `docs/product/FEATURES.md` — **feature catalogue (David, 2026-10-07): what the product can do today**, per area, with status (✅ in the app · 📱 verified on a phone · 🛠 backend only · 🗓 planned · ⏸ post-MVP), free/paid, roadmap ID and date. It is the source for the website, store listings and audience material, so it must never lag behind: every PR that adds, changes or removes something a parent, child or admin can see updates its row; when David confirms a feature on a device, change it to 📱 with date and build. Facts only — nothing planned may read as available.
6. `HANDOFF.md` + `ROADMAP.md` as before.
Exception: unattended breed runs document only in `docs/breeds/<slug>.md` (ADD_BREED_RUNBOOK.md) and never edit the shared docs above (David 2026-10-15).
Keep the claude.ai Project copies (`petprep/*.md`) in sync after merges — **always including `petprep/HANDOFF.md`** whenever `HANDOFF.md` changed: a new session without the repo (claude.ai chat, »nadaljuj«) starts from that copy (David 2026-11-21). No child personal data in any doc.

## Engineering rules
**Backend:** thin controllers → Service classes; FormRequest for every input; Policies/Sanctum abilities for authz (not ad-hoc `isParent()`); multi-row writes in `DB::transaction`; **no external HTTP inside transactions** — dispatch a queued Job; webhooks fail **closed** when the secret is missing; broadcasts on `PrivateChannel`; every per-pet wall-clock rule (quiet hours, midnight, feed windows, step day …) evaluated in `Pet::effectiveTimezone()` (the pet's own zone, falling back to the family zone — David 2026-11-09); family-wide rules without a pet in the family zone; store UTC.
**Mobile:** strict TS, no `any`; server state via TanStack Query, UI-only state in Zustand; types from `schema.ts`; every user-visible string through i18n (once M1-18 lands); test on a dev build for native modules (HealthKit, RevenueCat, notifications don't run in Expo Go).
**Website (`pet-prep-website`) — all languages rule (David 2026-11-16: »Vse mora biti v vseh jezikih ki jih podpiramo. To je. Pravilo«):** every page, tool and feature ships in **all 15 site languages** (`locales` in `src/i18n/config.ts`), with natural translations — never SL + EN only. The only exception is a page David explicitly made single-language (/investors, EN). Pages still SL + EN only are tracked in ROADMAP M6-S08.
**Both:** the child is a minor — collect the minimum data, no analytics SDK without David's OK, no third-party calls carrying child PII. **General media rule (David 2026-11-15: »Če nek video še ne obstaja, mora biti funkcija onemogočena … preparing«; PRODUCT_SPEC §10.1):** a feature that plays its own clip is never usable without it — the server reports readiness in the state (`media_ready` / `ready`) and refuses the action with 422 `media_not_ready` without changing anything; the app shows it disabled with »… se še pripravlja« (never a word about pictures / videos being made) and enables it live when the state says ready. Media a feature needs are queued when it is bought / unlocked, not on first use. Reuse `GameMediaReadiness` (`pet_media`) or `ItemMediaService::actionReady()` (`item_media`) — no parallel mechanism; core care (feed, water, clean, take out / walk; also cleaning up accident / chewing / scratching events) is **never locked for missing media** and no gate may be added to it — the pet must not suffer because of us (**confirmed by David 2026-11-15**, PRODUCT_SPEC §10.1); confirmed the same day: the simple mode of school / games after exhausted automatic clip retries (David 2026-11-02) stays as the accepted exception to the rule, and treats re-lock for a few minutes at a life-stage change until the new stage's clip is stored; every new clip-playing feature adds its row to ARCHITECTURE *Feature readiness*.

## Scope guard (MVP)
Do NOT build: AR, GPS maps, weather API, vision vet (a text AI assistant for the REAL pet is IN scope since 2026-12-25 — PHASE2_SPEC §7, ROADMAP M6-A: no diagnosis, no medicines or doses), B2B QR coupons. (Cats are IN scope since 2026-10-07 — species → breed picker, ROADMAP M5-R06 — but need a care spec first; don't build cat rules before David approves it. Multiple parents/children/pets per family is IN scope since 2026-10-04 — see `docs/decisions/ADR-012-family-model.md`.) Post-MVP ideas go to the backlog in `ROADMAP.md`.

## Speed rules (David, 2026-10-15 — "6 h for a small feature is unacceptable")
- **Tests:** agents run only the tests of the area they touched (the changed test files + their neighbours, e.g. `pest tests/Feature/BreedColour*`, `yarn test src/modules/petProfile`), plus `tsc` / `pint --test --dirty`. **The full Pest / Jest suite runs once, in CI** — never locally "just to be sure" (it takes ~35 min here and CI repeats it anyway). CI green is the gate.
- **QA review only where risk is real:** auth / sign-in, payments, deletion or export of data, child data / privacy, security, migrations on existing data, money / AI-cost logic. Everything else (UI, copy, small features, docs, breed runs) ships on tests + green CI. Where QA runs: **one round** — fix the blockers/majors, no second full review unless a blocker touched security.
- **Parallel, not serial:** agree the API contract first, then backend and mobile agents work at the same time.
- **Small PRs, merge as soon as CI is green;** bring the branch up to date with `main` right before CI, not after.
- **Docs:** update only the docs whose content really changed (FEATURES for user-visible changes, DECISIONS for decisions, HANDOFF one short line). No doc churn for its own sake — but the **technical documentation gate** (Living documentation) applies to every PR without exception; speed never justifies stale docs.
- Targets: small task (one screen / one fix) ≤ 45 min from request to merge; medium feature (backend + app) ≤ 2 h.

## Orchestration
**Long sessions (David, 2026-10-06):** when a session gets very long (older context already compacted into summaries) or after a larger finished block of work, run `/handoff` so `HANDOFF.md` is complete, then recommend David to start a new session; the new agent starts by reading `HANDOFF.md`.
**Steps for David (2026-10-25):** When a merged change needs David to do something (credentials, env, store forms, admin switches), tell him the exact steps in the same message and add them to HANDOFF §1b — never only 'see DEPLOYMENT.md' (David 2026-10-25).
### Orchestrator operating rules (David, 2026-12-05 — binding for every agent)
1. **Session start:** read `CLAUDE.md`, `HANDOFF.md` (§1, §1b, §5, newest §6 entries) and `git log` + PRs since the newest §6 entry. When David writes only »nadaljuj«, continue with the top of §5 — don't ask what to do.
2. **Subagents run as separate cloud sessions:** every non-trivial piece of work goes to a subagent started as its own cloud session — **`mcp__claude-code-remote__create_session`** (with `source_url`, `model`, a title and tags) — so David sees it in his session list and can open it (`Agent` with `isolation: "remote"` silently ran in-process on 2026-12-05 — don't rely on it) — never hidden in-process subagents. If a separate session is not available, tell David and ask how to proceed; never silently fall back to in-process subagents. Each subagent gets a self-contained brief (context, files, definition of done, which tests to run) — it cannot see the orchestrator's conversation. **One subagent = one new branch from fresh `main` = one PR. Never push to an existing PR branch; a follow-up fix is a new PR from a new branch.** Run in parallel only tasks that don't touch the same files.
3. **Model choice — don't burn money:** `haiku` for mechanical work (waiting on CI / fal / deploy, reading annotations, doc syncs, renames, lint, code search); `sonnet` for normal work (features, bug fixes, tests, website pages, translations, nightly breeds); `opus` for critical work (architecture, payments, sign-in, personal data, migrations on existing data, AI-cost logic, the QA round, a bug `sonnet` could not fix); `fable` only after David's explicit »ja«. Start with the cheaper model and escalate only when it can't cope or the task is critical. Long waiting / polling is never done by an expensive model — hand it to a `haiku` subagent. The §6 entry names the model family that did the task.
4. **Log everything, not just the latest state:** after every session (orchestrator and each subagent) add a dated HANDOFF §6 entry — who (orchestrator / subagent, model family), branch, PR, what was done, what is not verified, debt, next step. Never delete old entries; when §6 gets too long move them verbatim to `docs/engineering/handoff-archive.md`. Every David decision goes to `docs/product/DECISIONS.md` (who, what, why, PR) in the same PR. After every merge that changes `HANDOFF.md`, update the claude.ai Project copy `petprep/HANDOFF.md`. Technical docs ship in the same PR as the code, no exceptions.
5. **What David must do:** every step for him (env / secret, admin setting, store, phone test, decision) goes to HANDOFF §1b with exact clicks **and** to his »Moj TODO« sheet (Claude Sheet via the Claude Docs connector). Never write secret values — only the variable name and where to set it. Ask open questions as a choice with a recommended answer.
6. **Merge and deploy:** merge the PR yourself once `CI OK` is green; for payments, sign-in, personal data, migrations on existing data and AI cost run one QA round first (separate `opus` subagent). Production deploys run only daily or on David's explicit request. Never claim something is or isn't done before checking code, PRs and Actions. Speed matters — a simple task must not take hours.

Delegate by area: `backend-engineer`, `mobile-engineer`, `qa-reviewer` (independent review before merge), `devops` (Hetzner / Docker / CI), `growth-marketer` (copy, funnels, decks — Slovenian/English). Slash commands: `/handoff`, `/verify`, `/feature <ID>`, `/deploy`.

## Secrets & infra
Production: `https://api.petprep.si` — Hetzner CX23, Ubuntu 26.04, `138.199.172.97`, Docker Compose + Caddy, PHP 8.3 (PHP-FPM production image `backend/docker/production`, OPcache; Caddy serves `public/` and pet media directly). Docs: `docs/PRODUCTION_DEPLOYMENT.md`, `docs/PRODUCTION_ENV.md`; open findings in `docs/engineering/DEPLOYMENT.md`; growth / multi-country plan in `docs/engineering/SCALING.md` (update it when infra changes). Run `eas` only from `mobile/`. **Never change `mobile/app.json` `name`, `version`, `ios.bundleIdentifier` or `android.package` — David owns app identity and versions (2026-10-06).**
Secrets live only in `backend/.env`, `mobile/.env`, `mobile/credentials.json` (local, gitignored) and `/opt/petprep/.env` (server). Don't read or print `.env` contents unless David asks; use `.env.example` for key names. `ACCESS.md` has dev-only credentials.
