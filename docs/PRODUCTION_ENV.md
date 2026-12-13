# PetPrep — Production Environment Variables Reference

This document describes all environment variables used by the PetPrep production stack.

> ⚠️ **SECURITY NOTICE:** Real production secrets must NEVER be committed to Git. The `.env` file resides securely on the server at `/opt/petprep/.env`.

---

## 1. Application Core

| Variable | Required | Secret | Purpose | Example / Format |
| :--- | :--- | :--- | :--- | :--- |
| `APP_NAME` | Required | No | Name of the application | `PetPrep` |
| `APP_ENV` | Required | No | Environment mode (must be `production`) | `production` |
| `APP_KEY` | Required | **Yes** | 32-character AES encryption key (generated once) | `base64:...` |
| `APP_DEBUG` | Required | No | Debug mode (must be `false` in production) | `false` |
| `APP_URL` | Required | No | Full public URL of the application | `https://api.yourdomain.com` |
| `APP_TIMEZONE` | Optional | No | Timezone for timestamps | `UTC` |
| `APP_LOCALE` | Optional | No | Default application locale | `en` |
| `DOMAIN` | Required | No | Domain name used by Caddy for TLS routing | `api.yourdomain.com` |

---

## 2. Database (PostgreSQL 18)

| Variable | Required | Secret | Purpose | Example / Format |
| :--- | :--- | :--- | :--- | :--- |
| `DB_CONNECTION` | Required | No | Database driver | `pgsql` |
| `DB_HOST` | Required | No | PostgreSQL host container name | `postgres` |
| `DB_PORT` | Required | No | PostgreSQL port | `5432` |
| `DB_DATABASE` | Required | No | Production database name | `petprep_production` |
| `DB_USERNAME` | Required | **Yes** | PostgreSQL production user | `petprep_user` |
| `DB_PASSWORD` | Required | **Yes** | PostgreSQL strong password | `secure_generated_password` |

---

## 3. Redis (Cache, Queues, Broadcasting)

| Variable | Required | Secret | Purpose | Example / Format |
| :--- | :--- | :--- | :--- | :--- |
| `REDIS_CLIENT` | Required | No | PHP Redis client extension | `phpredis` |
| `REDIS_HOST` | Required | No | Redis host container name | `redis` |
| `REDIS_PORT` | Required | No | Redis port | `6379` |
| `REDIS_PASSWORD` | Optional | **Yes** | Redis authentication password | `null` or `password` |
| `CACHE_STORE` | Required | No | Cache driver (`redis` or `database`) | `redis` |
| `QUEUE_CONNECTION` | Required | No | Queue connection (`redis`) | `redis` |
| `REDIS_TIMEOUT` / `REDIS_READ_TIMEOUT` | Optional | No | Redis connect / read timeout in seconds (fail fast when Redis is down) | `2.0` |
| `SYSTEM_HEALTH_CAPTURE` | Optional | No | Store reported exceptions + error log lines in `system_errors` for `/admin/system-health` (`false` = kill switch) | `true` |
| `SYSTEM_HEALTH_ISOLATED_CONNECTION` | Optional | No | Write captured errors over a second PostgreSQL connection (`system_health`, opened only when an error is recorded; `lock_timeout` 2 s, `statement_timeout` 3 s) so a rolled-back transaction keeps the row. Each PHP process may hold 1 extra PG connection. | `true` |
| `SYSTEM_HEALTH_DISK_ALERT_PERCENT` | Optional (D31) | No | Root disk usage (%) from which `system-health:disk-check` posts one Discord `disk_space` alert per day and the System health disk tile turns yellow | `80` |
| `SYSTEM_HEALTH_DISK_PATH` | Optional (D31) | No | Path whose file system is measured (must be on the server's root disk) | `storage_path()` (the `app_storage` volume) |
| `SESSION_DRIVER` | Required | No | Session storage driver | `database` or `redis` |
| `SESSION_SECURE_COOKIE` | Set by compose | No | Session cookie only over HTTPS (security fix 2026-12-05, AUDIT-2026-11-25 §1.2). `compose.production.yaml` sets `true` for every PHP container; override only for a test server without TLS | `true` |
| `ADMIN_TWO_FACTOR` | Optional | No | Every superadmin must pass a TOTP code for `/admin` (M0-16). Never `false` in production — it exists for the test suite | `true` |
| `ADMIN_MCP_ENABLED` | Optional | No | Admin MCP server `POST /mcp` (M5-11, `docs/engineering/ADMIN_MCP.md`). `false` = 404 for everyone (kill switch); tokens are created in /admin → MCP access | `true` |
| `SUPERADMIN_EMAIL` / `SUPERADMIN_PASSWORD` | Optional | **Yes** (password) | Only for a first `db:seed` on an empty database: `SuperadminSeeder` creates this superadmin if it does not exist. Without both, nothing is created in production; an existing account is never changed. Remove the password from `.env` after the first seed | — |

---

## 4. Laravel Reverb (WebSockets)

| Variable | Required | Secret | Purpose | Example / Format |
| :--- | :--- | :--- | :--- | :--- |
| `BROADCAST_CONNECTION` | Required | No | Broadcast driver | `reverb` |
| `REVERB_APP_ID` | Required | No | Reverb Application ID | `763538` |
| `REVERB_APP_KEY` | Required | No | Reverb public app key (shared with mobile) | `clxd3fw5l7ggxgagu281` |
| `REVERB_APP_SECRET` | Required | **Yes** | Reverb server secret key | `secure_secret_key` |
| `REVERB_HOST` | Required | No | Public domain for WebSockets | `api.yourdomain.com` |
| `REVERB_PORT` | Required | No | Public WebSocket port (443 through Caddy) | `443` |
| `REVERB_SCHEME` | Required | No | Public scheme (`https` / `wss`) | `https` |
| `REVERB_SERVER_HOST` | Required | No | Internal binding host | `0.0.0.0` |
| `REVERB_SERVER_PORT` | Required | No | Internal listening port | `8080` |
| `REVERB_MAX_REQUEST_SIZE` | Optional | No | Max HTTP request Reverb accepts (the server's event publish). Default 65 536 since M5-T09 / T10 — a `PetUpdated` with every school / game clip URL is ≈ 9 kB (measured largest: 8 768 B payload / 9 677 B publish body for a puppy with every clip; the old default 10 000 was too tight). Not to be confused with `REVERB_APP_MAX_MESSAGE_SIZE` (default 10 000), which only limits messages a **client** sends over the WebSocket — never the server's broadcasts. A change of `config/**` or `/opt/petprep/.env` recreates Reverb on the next deploy (fingerprint D19) | `65536` |

---

## 5. Third-Party Integrations & Services

| Variable | Required | Secret | Purpose | Example / Format |
| :--- | :--- | :--- | :--- | :--- |
| `FAL_AI_API_KEY` | Optional | **Yes** | fal.ai API key for Kling 3.0 / Flux | `fal_key_...` |
| `FAL_AI_BILLING_KEY` | Optional (M5-T15) | **Yes** | fal.ai key with the **`billing:usage:read`** scope (fal key presets *BILLING*, *READONLY* or *FULL*), used only to read the account balance (`GET api.fal.ai/v1/account/billing?expand=credits`) shown on `/admin/system-health` / dashboard and for the low-balance warning. Empty → `FAL_AI_API_KEY` is tried; if that key lacks the scope (fal answers 401 / 403) the balance shows as *unknown* and only the existing `fal_balance` refusals warn. The warning threshold is set in `/admin → AI budget` (default 20 $), not here | `fal_key_...` |
| `DISCORD_ALERTS_WEBHOOK_URL` | Optional (M5-T19) | **Yes** | Discord channel webhook for admin alerts (David 24. 10. 2026): every AI budget (80 % / 100 %, production + AI Lab, day + month) and fal.ai balance (low / exhausted) warning that reaches the superadmins' bell is also posted once to this channel (`App\Services\Alerts\DiscordWebhook`; amounts only). **M5-05:** also every new mobile app error and an app error spike (20 in one hour) — at most once per error per day, no user / family / pet data. **M6-S03:** also every partner inquiry from petprep.si (`New partner inquiry, type: <type>` + the `/admin/partner-inquiries` link only — no company, name or e-mail). No new env variable: the inquiry form uses this webhook and the superadmin switch »Partner inquiries« (`/admin → Feature switches`, default on). Create it in Discord: channel → *Edit channel* → *Integrations* → *Webhooks* → *New webhook* → *Copy webhook URL*. Must start with `https://`; empty → no Discord posts. Never logged or shown; test with `/admin/system-health` → *Test Discord*. Takes effect after the next deploy (containers recreated) | `https://discord.com/api/webhooks/<id>/<token>` |
| `KLAVIYO_PRIVATE_KEY` | Optional (M6-S10) | **Yes** | Klaviyo private API key (scopes Profiles, Lists, Subscriptions, Data Privacy: full) for the hourly website e-mail sync (`klaviyo:sync-contacts`) and for deleting a Klaviyo profile when a contact is deleted in `/admin`. Empty → no sync; deletions log a warning (delete by hand). Never logged | `pk_…` |
| `KLAVIYO_LIST_ID` | Optional (M6-S10) | No | Id of the PetPrep list in Klaviyo — the same list the website subscribes early access to. Sync runs only with key **and** list id | `AbCdEf` |
| `FAL_AI_JWKS_URL` | Optional | No | fal.ai public keys for ED25519 webhook verification (no shared secret needed) | `https://rest.fal.ai/.well-known/jwks.json` |
| `FAL_AI_MEDIA_HOSTS` | Optional | No | Allowed hosts for generated media | `fal.media` |
| `AI_DAILY_BUDGET_USD` | Optional | No | Cap on **estimated** fal.ai spend per day (M4-07); calls over it are refused (fail closed), pets work without media. `0` = no AI calls. **Default only** — since M4-07b the superadmin sets the budget in `/admin → AI budget` (no restart); an empty admin field falls back to this value | `5` |
| `AI_MONTHLY_BUDGET_USD` | Optional | No | Cap on estimated fal.ai spend per month — default only, overridden in `/admin → AI budget` (M4-07b) | `50` |
| `AI_BUDGET_TIMEZONE` | Optional | No | Day / month boundary for the caps (operations clock) | `UTC` |
| `AI_REFERENCE_IMAGE_PROFILE` | Optional | No | Image profile from `config/media.php` for new pets' reference image (David 2026-10-05: Nano Banana Pro). **Remove the line** from an old `/opt/petprep/.env` that still says `flux_schnell` — an unknown key falls back to the default with an error log; the deploy preflight warns about non-default values | `nano_banana_pro` |
| `AI_STATE_VIDEO_PROFILE` | Optional | No | Video profile for the pet state videos (M4-03; David 2026-10-05: Kling 3.0 Pro, 5 s, no audio). `kling_v16_legacy` no longer exists (falls back to the default + error log) | `kling_v3_pro` |
| `AI_KEYFRAME_PROFILE` | Optional | No | Image-edit profile for the state KEY IMAGES (M5-T08; David 2026-10-21: Nano Banana Pro Edit, ~$0.15 each). An unknown / disabled key → no key images (pets fall back to the pre-M5-T08 clips) | `nano_banana_pro_edit` |
| `AI_STATE_MEDIA_ENABLED` | Optional | No | **Do not use as the switch.** State media (key images, loops, transitions) is switched by the superadmin in `/admin → Feature switches` (`app_settings.state_media`, audited — M5-T08b, David 2026-10-21). This env value is only the default while no row exists; off in the panel also stops what is already queued, retried and swept (read uncached by the workers); back on resumes the waiting items at once (`ResumeStateMedia` job, queue worker needed) | `true` |
| `AI_PHASE_CLIPS_ENABLED` | Optional | No | **Do not use as the switch.** School & game phase clips + their pose images (M5-T09 / T10) are switched by the superadmin in `/admin → Feature switches` → »School & game clips« (`app_settings.phase_clips`, audited — QA PR #332 M2, David 2026-10-21). This env value is only the default while no row exists; off in the panel also stops what is already queued, retried and swept (read uncached by the workers); back on resumes the waiting items (`ResumeStateMedia`). Needs state media on too | `true` |
| `AI_FRUGAL_CLIPS_ENABLED` | Optional | No | **Do not use as the switch.** Frugal clips (David 2026-10-30: one school attention clip, 3 s low-motion loops served as a ping-pong — ~1,68 $ less per look and stage; the reversed `sleeping_to_idle` was dropped the same day) are switched by the superadmin in `/admin → Feature switches` → »Frugal clips« (`app_settings.frugal_clips`, audited, read uncached by the workers). Only changes how NEW media are made. This env value is only the default while no row exists. Before switching on: `docker compose … exec app php artisan media:frugal-preview --look=<id>` (0 $) | `false` |
| `AI_QUALITY_CHECK_MODE` | Optional | No | **Do not use as the switch.** The clip quality check (David 2026-10-23) mode is set by the superadmin in `/admin → Feature switches` → »Quality check« (`app_settings.quality_check`, audited): `off` (no check, old behaviour) · `shadow` (verdicts + metrics recorded, every clip still shown, nothing regenerated) · `enforce` (one automatic regeneration, a second failure hidden — »Needs review«). This env value is only the default while no row exists | `shadow` |
| `AI_QC_MIN_MEAN_DIFF` / `AI_QC_MIN_MEAN_DIFF_LOW_MOTION` / `AI_QC_SPIKE_MIN_DIFF` / `AI_QC_SPIKE_RATIO` / `AI_QC_MAX_TAIL_SHARE` / `AI_QC_MIN_END_SSIM` / `AI_QC_MAX_DURATION_DRIFT` | Optional | No | Technical thresholds of the quality check (QA #363 M1) — tune them from `media:quality-check --dry-run` numbers without a code change (redeploy / recreate the app containers to apply). Low-motion = `sleeping`, `low_energy`, `sick`, `ball_waiting`, school `*_attention` | `0.25` / `0.03` / `12` / `8` / `0.7` / `0.45` / `1.0` |
| `AI_QUALITY_VISION_ENABLED` | Optional | No | The AI vision model of the quality check (`media.profiles.vision.openrouter_vision_gemini_flash`, fal `openrouter/router/vision`, model `AI_QUALITY_VISION_MODEL`, production budget). **On by default since 2026-11-04** (David approved; since 2026-12-03 Gemini 3.8 Flash at OpenRouter token rates $0.75 / $3.75 per 1M in / out, measured 2026-12-03 ≈ $0.0015 per still check, ≈ $0.005 per clip check, $0.011 reserved per call). `false` = emergency off: stills are stored unchecked, clips judged by the technical check alone (»not AI-checked«) | `true` |
| `AI_QUALITY_STILLS_MODE` | Optional | No | **Do not use as the switch.** The AI check of ITEM still images before a video is made (David 2026-11-04: item key images, catalogue pictures) is set by the superadmin in `/admin → Feature switches` → »Item check mode« (before 2026-11-19 »Item image check mode«) (`app_settings.quality_check.stills_mode`, audited): `off` · `shadow` (verdict recorded, used anyway) · `enforce` (a failed picture is regenerated with a new seed ≤ 2×, then not used). Since 2026-11-19 the same mode also decides the AI realism check of every ITEM clip (while »AI vision call of the clip check« is on). Only the default while the row has no `stills_mode` | `enforce` |
| `AI_QUALITY_PET_STILLS_MODE` | Optional | No | **Do not use as the switch.** The same check for PET / look key and pose images (QA #736 M2) — `/admin → Feature switches` → »Pet image check mode« (`app_settings.quality_check.pet_stills_mode`). Shadow until David has looked at the verdicts (~48 h), then Enforce in the panel. Only the default while the row has no `pet_stills_mode` | `shadow` |
| `AI_QUALITY_STAGE_MODE` | Optional | No | **Do not use as the switch.** The »looks older« check of life-stage reference images (David 2026-11-28) — `/admin → Feature switches` »Life-stage image check mode« (`app_settings.quality_check.stage_mode`) wins; this env is only the default while no admin row has the key: `off` \| `shadow` (default — verdict recorded, the image always used) \| `enforce` (≤ 2 remakes with a stronger prompt, then the last image is kept + one Discord post). |
| `AI_QUALITY_CLIP_AI` | Optional | No | **Do not use as the switch.** Whether the CLIP check makes its paid AI vision call (QA #736 M3) — `/admin → Feature switches` → »AI vision call of the clip check« (`app_settings.quality_check.clip_ai`). Off = clips judged by the free technical check alone (pet clips and, since 2026-11-19, item clips too); the still checks are not affected. Only the default while the row has no `clip_ai` | `true` |
| `AI_QUALITY_MAX_RECHECK_REGENERATIONS` | Optional | No | At most this many item key images one `media:still-check` run regenerates (each ≈ $0.15 + its clip); the rest stay unchecked for the next run. Also the default cap of `media:item-recheck --run` (2026-11-19, `--max-regenerations` overrides) | `10` |
| `AI_QUALITY_MAX_STILL_RETRIES` | Optional | No | Automatic regenerations of a still per chain after a failed check, before »Needs review« / the self-healing fallback. Item clips use the same budget for a failed technical OR (since 2026-11-19) AI realism check; a clip whose item is wrong spends a try of its key image AND of the clip (both chains capped by this number). Each try uses a calmer / stricter prompt variant; after the last try a durable item (bed, bowls, toys) is given up at once and shows its last passed key image (2026-11-19) | `2` |
| `AI_QUALITY_VISION_PROFILE` | Optional | No | Vision profile key for the quality check | `openrouter_vision_gemini_flash` |
| `AI_QUALITY_VISION_MODEL` | Optional | No | OpenRouter model id the quality-check vision profile sends to fal `openrouter/router/vision` (David 2026-12-03: `google/gemini-3.8-flash` replaced `google/gemini-2.5-flash`, which OpenRouter retired ~2026-12-02 — every check then failed open with a 422). Swap only to a vision model of similar price: the per-call reservation (`pricing.usd` $0.011 = 4 500 in + 2 000 out tokens at $0.75 / $3.75 per 1M; `max_tokens` 2000 because thinking tokens count inside it) assumes it. Recreate the app / worker containers to apply | `google/gemini-3.8-flash` |
| `FFMPEG_BINARY` / `FFPROBE_BINARY` | Optional | No | ffmpeg / ffprobe binaries of the quality check (the production image installs both on `PATH`) | `ffmpeg` / `ffprobe` |
| `MEDIA_COMPRESS_CRF` / `MEDIA_COMPRESS_PRESET` / `MEDIA_COMPRESS_MIN_SAVING_PERCENT` / `MEDIA_COMPRESS_MIN_SSIM` / `MEDIA_COMPRESS_THREADS` / `MEDIA_COMPRESS_NICE` / `MEDIA_COMPRESS_PROCESS_TIMEOUT` / `MEDIA_COMPRESS_TIME_BUDGET` / `MEDIA_COMPRESS_MIN_FRAME_SSIM` / `MEDIA_COMPRESS_MEMORY_MB` / `MEDIA_COMPRESS_ORIGINAL_GRACE_MINUTES` / `MEDIA_COMPRESS_PIPELINE_PRESET` / `MEDIA_COMPRESS_PIPELINE_PROCESS_TIMEOUT` | Optional | No | Stored video compression (David 2026-10-30, `media:compress`, `config/media.php` → `compression`). **Not the switch** — on / off is `/admin → Feature switches → »Video compression (disk)«` (default off). Memory cap = `prlimit --as` per ffmpeg (0 = none; below ~1536 MB a 1076 × 1924 encode fails). Grace ≥ 120 (longer than a signed media URL lives). Leave the defaults unless David decides otherwise. | `21` / `slow` / `30` / `0.98` / `2` / `19` / `300` / `600` / `0.95` / `2048` / `180` / `veryfast` (new clips in the pipeline) / `20` (× 4 calls < the job's 85 s) |
| `PET_MEDIA_DISK` | Optional | No | Where stored pet images / videos live (M4-05): unset / `local` / `pet_media` = `storage/app/pet-media` on the `app_storage` volume (served by Caddy); **`s3`** = the private bucket of `PET_MEDIA_S3_*` — `GET /api/media/*` then answers 302 to a short-lived presigned bucket URL. **David switches it only after `media:move-to-object-storage --verify`** (runbook DEPLOYMENT.md D23) | unset (`local`) |
| `PET_MEDIA_S3_BUCKET` | With `s3` | No | Private Hetzner Object Storage bucket (also needed before the switch for the move command and the System health check) | — |
| `PET_MEDIA_S3_KEY` / `PET_MEDIA_S3_SECRET` | With `s3` | **Yes** | S3 credentials of that bucket (Hetzner Console → Object Storage → credentials). Never in logs; also read by `backup-offsite.sh` for the mirror | — |
| `PET_MEDIA_S3_ENDPOINT` | Optional | No | S3 endpoint of the bucket's location | `https://fsn1.your-objectstorage.com` |
| `PET_MEDIA_S3_REGION` | Optional | No | Region / location name | `fsn1` |
| `PET_MEDIA_S3_PATH_STYLE` | Optional | No | `true` = path-style URLs (`endpoint/bucket/key`); default virtual-hosted (`bucket.endpoint/key`) | `false` |
| `PET_MEDIA_S3_PREFIX` | Optional | No | Key prefix inside the bucket (`pet-media/{pet_id}/…`, `pet-media/looks/{id}/…`) | `pet-media` |
| `PET_MEDIA_S3_URL_TTL_SECONDS` | Optional | No | Lifetime of the presigned bucket URL the media route redirects to (60–3600; never past the signed `/api/media` URL's expiry) | `300` |
| `PET_MEDIA_MAX_IMAGE_MB` | Optional | No | Largest image downloaded from fal | `25` |
| `PET_MEDIA_MAX_VIDEO_MB` | Optional | No | Largest video downloaded from fal | `60` |
| `PET_MEDIA_DOWNLOAD_TIMEOUT` | Optional | No | Seconds per download (capped at 80 — below the queue's `retry_after`, 150 s since 2026-11-19 — `REDIS_QUEUE_RETRY_AFTER`, keep it above every job `$timeout`: `UpgradePetsToStateMedia` 120 s, `CheckItemMediaQuality` 110 s) | `60` |
| `PET_MEDIA_URL_TTL_MINUTES` | Optional | No | Lifetime of the signed media URLs in API responses (min 10); URLs stay identical for half of it and are valid between TTL and 1.5 × TTL | `60` |
| `PET_MEDIA_SERVE_VIA` | Optional | No | Who sends the bytes of `GET /api/media/{id}` (M4-05b): `caddy` = PHP checks signature + authz, Caddy serves the file (`X-Accel-Redirect`, read-only `app_storage`); `php` = stream from PHP (the app default for local dev / tests). **Production default `caddy` comes from `compose.production.yaml`** — leave the line out of `/opt/petprep/.env`; set `php` only as an emergency fallback (PRODUCTION_DEPLOYMENT.md §7), then `docker compose … up -d app` | `caddy` |
| `AI_PET_DNA_VERSION` | Optional | No | DNA for new pets: `2` unique traits (M4-08), `1` pre-M4 anchors | `2` |
| `AI_LAB_ENABLED` | Optional | No | Show the Filament AI Lab (superadmin only) | `true` |
| `AI_LAB_MAX_RUN_USD` | Optional | No | Max estimated cost of one AI Lab run — default only, overridden in `/admin → AI budget` (M4-07c) | `3` |
| `AI_LAB_DAILY_USD` | Optional | No | Separate AI Lab budget per day (lab spend never counts against the pets' caps) — default only, overridden in `/admin → AI budget` (M4-07c) | `3` |
| `AI_LAB_MONTHLY_USD` | Optional | No | Separate AI Lab budget per month — default only, overridden in `/admin → AI budget` (M4-07c) | `30` |
| `FAL_MODEL_*` | Optional | No | Override a profile's fal endpoint id (`FAL_MODEL_FLUX_SCHNELL`, `FAL_MODEL_FLUX2_PRO`, `FAL_MODEL_NANO_BANANA_PRO`, `FAL_MODEL_SEEDREAM`, `FAL_MODEL_KLING_V3_PRO`, `FAL_MODEL_KLING_V26_PRO`, `FAL_MODEL_VEO31_FAST`, `FAL_MODEL_VEO31_LITE`) — only `owner/model/...` ids are accepted. **The price stays the profile's** (`config/media.php`): overriding the endpoint does not change the cost estimate | `fal-ai/flux-2-pro` |
| `PUSH_ENABLED` | Optional | No | Escalation pushes via Expo (M3-02). **Production default `true` comes from `compose.production.yaml`** — leave the line out of `/opt/petprep/.env`; set `false` there only to silence all pushes (then `docker compose … up -d`). Tests / local default `false` | `true` |
| `EXPO_ACCESS_TOKEN` | **Required before the closed beta** (PR #35 review) | **Yes** | expo.dev access token (robot user, scope: push) sent as `Authorization: Bearer` to the Expo Push API. **Turn on "Enhanced security for push notifications"** for the `petprep` project on expo.dev at the same time — without it anyone who learns a device's Expo token can push to it. Empty = unauthenticated sends (works today, not acceptable with real families) | `expo_...` |
| `PUSH_DEDUPE_MINUTES` | Optional | No | Duplicate guard: the same pet + push type at most once per window | `30` |
| `REVENUECAT_WEBHOOK_SECRET` | **Required before RevenueCat is enabled** (M3-08) | **Yes** | Shared secret of `POST /api/webhooks/revenuecat`; set the webhook's Authorization header in RevenueCat to `Bearer <this value>`. **Fails closed:** empty → every webhook call is answered 503 and nothing is processed. Replaces `REVENUECAT_SECRET_KEY` (no longer read) | long random string |
| `PAYMENTS_TRIAL_ENABLED` | Optional | No | M6-T01 (TRIAL_SPEC): `true` (default) = a new app build (`trial_v1`) gives the family's first new pet a 7-day trial from birth; `false` = no new trials (running ones end normally) | `true` |
| `PAYMENTS_TRIAL_DAYS` | Optional | No | Length of the M6-T01 trial in days (min 1) | `7` |
| `PAYMENTS_ENFORCED` | Optional | No | Kill switch for the payment lock (M3-11, `config/payments.php`). `false` (default) = an unpaid challenge keeps playing, no payment pushes. `true` (M3-13, no free trial) = an unpaid challenge dog is locked from its birth (contract) until a purchase — except the family's 7-day trial pet from a `trial_v1` build (M6-T01), locked 7 days after its birth. Set `true` only after the payments go-live checklist (DEPLOYMENT.md D7a) | `false` |
| `PETPREP_CATS_ENABLED` | Optional | No | **Since M5-R06-09 (2026-10-10) only a backwards-compatible override:** cats are switched in `/admin → Funkcije` (off / test families / everyone, stored in `app_settings`, default off). `true` forces *everyone* whatever the admin setting says (the admin page shows a warning); `false` / unset lets the admin switch decide — **keep it `false`/unset**. In every mode only an app build that declares `species_cat` gets a cat; switching off stops new cats only, existing cats keep working | `false` |
| `REVENUECAT_CHALLENGE_PRODUCTS` | Optional | No | Comma-separated store product id(s) of the consumable 12-week challenge (M3-11, PAYMENTS_SPEC P1); each purchase = one challenge credit. Replaces `REVENUECAT_ENTITLEMENTS` (never deployed, no longer read) | `petprep_challenge_12w` (default) |
| `REVENUECAT_WISH_PRODUCTS` | Optional | No | M6-W02 »Želje«: store product ids of the wish items as `product_id:item_key` pairs, comma-separated (item keys `bed`, `bowls`, `toy_1`, `toy_2`, `collar`, `treats`, `welcome_bundle` — `shop_items`); each purchase = one wish credit the parent app redeems for a pet. Change only if the store ids differ from the defaults | `petprep_wish_bed:bed,petprep_wish_bowls:bowls,petprep_wish_toy_1:toy_1,petprep_wish_toy_2:toy_2,petprep_wish_collar:collar,petprep_wish_treats_10:treats,petprep_wish_bundle_welcome:welcome_bundle` (default) |
| `REVENUECAT_CHAPTER_PRODUCTS` | Optional | No | M6-C01 chapters: store product ids of the chapters as `product_id:chapter` pairs, comma-separated; each purchase = one chapter credit the parent app uses to start the next chapter of a pet. Change only if the store id differs from the default | `petprep_chapter_2:2` (default) |
| `REVENUECAT_ACCEPT_SANDBOX` | Optional | No | Whether SANDBOX purchases create / revoke challenge credits (they are always stored). Default `false` when `APP_ENV=production`, `true` elsewhere — set `true` in production only for a store review / TestFlight phase | `false` |
| `REVENUECAT_PUBLIC_KEY` | Optional | No | RevenueCat public SDK key | `test_...` or `appl_...` |
| `STRIPE_SECRET_KEY` | **Required before a shop switch goes on** (M6-S09) | **Yes** | Restricted Stripe key of the account »David Tacer s.p.« (stays on the s.p. until PetPrep d.o.o. is VAT-registered and has its own Stripe account — DECISIONS 2026-12-05) (Developers → API keys → Create restricted key): **Checkout Sessions: Write; Products, Prices, Payment Intents: Read**. Used by `POST /api/shop/checkout`, the order lookup / fulfilment and `shop:sync-products`. Empty → checkout 503. Test key (`rk_test_…`) first, live key (`rk_live_…`) after the dry run. | `rk_live_…` |
| `STRIPE_WEBHOOK_SECRET` | **Required** (M6-S09) | **Yes** | Signing secret of the webhook endpoint `https://api.petprep.si/api/webhooks/stripe` (Developers → Webhooks → »PetPrep web shop« → Reveal) — events `checkout.session.completed`, `checkout.session.async_payment_succeeded`, `checkout.session.async_payment_failed`, `charge.refunded`, `charge.dispute.created`, `charge.dispute.closed`, API version `2025-03-31.basil`. **Fails closed:** empty → 503, Stripe retries. Test and live endpoints have DIFFERENT secrets. | `whsec_…` |
| `STRIPE_PRICE_GIFT_VOUCHER` | **Required for the gift voucher** (M6-S09) | No | Price id of »PetPrep Gift Voucher — 12-week challenge« (49,99 € VAT included, tax code eligible for Managed Payments). Only a session with exactly this price (quantity 1) is fulfilled. | test: `price_1Ucp0KEShsvVJ1lPgY9IEF3q` |
| `STRIPE_PRICE_PROMISE_KIT` | **Required for the promise kit** (M6-S09) | No | Price id of »PetPrep Promise Kit« (6,90 € VAT included). | test: `price_1Ucp0KEShsvVJ1lP33ltYxfp` |
| `STRIPE_ACCEPT_TEST_MODE` | Optional (M6-S09) | No | Accept test-mode sessions and events (orders / vouchers with environment `SANDBOX`). `true` only for the dry run with TEST keys; **must be `false` with live keys** (a SANDBOX voucher never redeems while it is `false`). | `false` (default) |
| `STRIPE_API_VERSION` / `STRIPE_API_BASE` | Optional (M6-S09) | No | Pinned Stripe API version (the webhook endpoint uses the same) / API base URL (tests). | `2025-03-31.basil` / `https://api.stripe.com` |
| `SHOP_MAIL_FROM_ADDRESS` / `SHOP_MAIL_FROM_NAME` / `SHOP_MAIL_REPLY_TO` / `SHOP_SUPPORT_ADDRESS` | Optional (M6-S09) | No | Sender, reply-to and support address of the shop e-mails. The sender must be allowed on `mail.datavallis.com` and in `petprep.si`'s SPF / DKIM. | `curio@petprep.si` / `Curio from PetPrep (fallback only — the name comes translated from `lang/<l>/shop.php` `from_name`)` / `hello@petprep.si` / `hello@petprep.si` |
| `GOOGLE_CLIENT_IDS` | Optional (M2-10c) | No (public ids) | Comma-separated Google OAuth client IDs (web, iOS, Android) accepted as the `aud` of a Google ID token at `POST /api/auth/social`. **Default = PetPrep's own web / iOS / Android ids (in `config/services.php`) — no server change needed**; set only to override. An explicitly empty value (`GOOGLE_CLIENT_IDS=`) disables Google sign-in (503 `provider_disabled`) | `<web-id>.apps.googleusercontent.com,<ios-id>.apps.googleusercontent.com` |
| `APPLE_AUDIENCES` | Optional | No (public ids) | Comma-separated `aud` values accepted for Sign in with Apple (M2-10c): the iOS bundle id, later a Services ID for Android / web. Unset → `com.datavallis.petprep` (Apple works without any env); an empty value disables Apple sign-in | `com.datavallis.petprep` |
| `GOOGLE_WEB_SIGNIN_CLIENT_IDS` | Optional (M6-S01b) | No (public id) | Comma-separated client id(s) of the Google OAuth client **»PetPrep website«** (type Web application, same Google Cloud project as the app clients) — the `aud` accepted **only** by `POST /api/web/parent-session` (gift redeem page sign-in on petprep.si). Never accepted by `/api/auth/social`, and the app ids (`GOOGLE_CLIENT_IDS`) are never accepted by the web endpoint. **Default = PetPrep's website client** (`config/services.php`, like the app ids — David created it 2026-11-11), so no server line is needed; an explicitly empty value disables the website's Google sign-in (503 `provider_disabled`). Steps: HANDOFF §1b step 24. | *(unset — default `1029107925972-6kanm5f1u2bha65ua73e4m09fbjn4cp7.apps.googleusercontent.com`)* |
| `APPLE_WEB_SERVICES_IDS` | Optional (M6-S01b) | No (public id) | Comma-separated Apple **Services ID(s)** of the website sign-in (`com.datavallis.petprep.web`, grouped with the App ID `com.datavallis.petprep`) — the `aud` accepted **only** by `POST /api/web/parent-session`. Never accepted by `/api/auth/social`; `APPLE_AUDIENCES` (the app) never accepted by the web endpoint. No key / client secret needed. **Default = `com.datavallis.petprep.web`** (registered 2026-11-11); an explicitly empty value → 503 `provider_disabled` for the website's Apple button. | *(unset — default `com.datavallis.petprep.web`)* |
| `APPLE_SIGN_IN_PRIVATE_KEY` | **Required for Apple token revocation** (M2-10c, App Store guideline 5.1.1(v)) | **Yes** | The Sign in with Apple private key (`AuthKey_Z8WR3WL68G.p8`) as **base64 of the whole file on one line**: `base64 -i AuthKey_Z8WR3WL68G.p8 \| tr -d '\n'` (raw PEM with `\n` escapes is accepted too). Used only by the queued `RevokeAppleTokenJob` after a parent with a linked Apple identity deletes the account. **Empty → revocation is skipped** (one neutral warning in the log; the deletion still succeeds). Read by every PHP container through `env_file: /opt/petprep/.env`; the job runs on the `queue` container (`--queue=auth,default`) | base64 string |
| `APPLE_TEAM_ID` | Optional | No (public id) | Apple Developer Team ID for the revocation `client_secret` (`iss`) and for the app-transfer migration (`apple:transfer-prepare` signs with the OLD team, `apple:transfer-complete` with the NEW team — `docs/engineering/IOS_APP_TRANSFER.md` A4 / C3). Default `4345XU4MU8` (Data Vallis) — after the iOS app transfer set the new team's id together with its `APPLE_KEY_ID` and `APPLE_SIGN_IN_PRIVATE_KEY` | `4345XU4MU8` |
| `APPLE_KEY_ID` | Optional | No (public id) | Key ID of the Sign in with Apple key (`kid`). Default `Z8WR3WL68G` | `Z8WR3WL68G` |
| `APPLE_CLIENT_ID` | Optional | No (public id) | **Override only:** `client_id` of Apple's `/auth/token` and `/auth/revoke`. Unset → the `aud` of the Apple token the parent re-authenticated with for the deletion (the id the code was issued to), else `com.datavallis.petprep` | (unset) |
| `MAIL_MAILER` / `MAIL_SCHEME` / `MAIL_HOST` / `MAIL_PORT` / `MAIL_USERNAME` / `MAIL_PASSWORD` | **Required** (M6-S09 shop e-mails, M2-10b account e-mails) | `MAIL_PASSWORD` **Yes** | The shop e-mails (codes, PDFs) are stored in `outbound_emails` and sent every minute by `emails:send` through David's mail server: `MAIL_MAILER=smtp`, `MAIL_SCHEME=smtps`, `MAIL_HOST=mail.datavallis.com`, `MAIL_PORT=465`, user + password of the sending mailbox. With `log` the queue "sends" into the log (nothing reaches the buyer). Since M2-10b (2026-12-06) it also sends the parents' account e-mails (e-mail confirmation code, forgotten-password code) — without a real mailer parents can't reset a password. The same mailer also e-mails the M5-T15 AI budget warnings to superadmins (admin alerts otherwise go to Discord, M5-T19). | `smtp` / `smtps` / `mail.datavallis.com` / `465` |

---

## 6. Runtime / deploy knobs (M4-05b — not secrets, normally NOT in `/opt/petprep/.env`)


Set by the image, `compose.production.yaml` or `deploy-production.sh`; listed so nobody adds them to the `.env` by accident.

| Variable | Where | Purpose | Default |
| :--- | :--- | :--- | :--- |
| `PETPREP_IMAGE_TAG` | compose interpolation | Image tag of `petprep-app` / `petprep-web`. The deploy script sets `next` only for the build + smoke test of the new release. **Never put it in `/opt/petprep/.env`** (compose would read it for every command) | `production` |
| `PETPREP_OPTIMIZE` | container env | What `docker/production/entrypoint.sh` caches on start: `full` (`php artisan optimize`), `config` (config + events), `none`. Auto: `full` for php-fpm, `config` for everything else | auto |
| `VIEW_COMPILED_PATH` | image (`Dockerfile`) | Compiled Blade views inside the container (`bootstrap/cache/views`), not on the shared volume | `/var/www/html/bootstrap/cache/views` |
| `APP_ENV` / `APP_DEBUG` | compose `environment` | Forced to `production` / `false` for every PHP container, whatever the `.env` says | `production` / `false` |
| `PETPREP_API_DOMAIN` | `/opt/petprep/.env` (optional) → compose → caddy | API site of the Caddyfile and the deploy health check (D18). Unset = the host of `APP_URL` (deploy script) | `api.petprep.si` |
| `PETPREP_CADDY_SITES` | `/opt/petprep/.env` (optional) → compose → caddy | `production` = API + `petprep.si` / `www` + raw-IP site; `api-only` = the API site only (a second server, e.g. the postponed dev server — no certificates for petprep.si). Unset = `production` when the API domain is `api.petprep.si`, else `api-only`. Other values fail the deploy preflight | derived |
| `DEPLOY_HEALTH_HOST` | deploy script env | Name checked with `curl --resolve <host>:443:127.0.0.1 https://<host>/up` | `PETPREP_API_DOMAIN` |
| `DEPLOY_HEALTH_IP_HOST` | deploy script env | Fallback health check: `Host:` header for `http://127.0.0.1/up` (the IP site, D8). Only with `PETPREP_CADDY_SITES=production`; empty = no fallback | `138.199.172.97` (production) / none |
| `DEPLOY_APP_WAIT_TRIES` | deploy script env | `php-fpm-ping` attempts (3 s apart) after `up -d` | `40` |
| `DEPLOY_RETRY_SLEEP` | deploy script env | Seconds between `artisan up` / health check attempts | `3` |
| `DEPLOY_ALLOW_NO_BACKUP` | deploy script env | `1` = continue when the pre-deploy backup fails (emergency only) | `0` |
| `DEPLOY_FORCE_MAINTENANCE` | deploy script env | `1` = maintenance mode even when no migration is pending (D19) | `0` |
| `DEPLOY_RECREATE_REVERB` | deploy script env | `1` = recreate reverb even when its inputs are unchanged (D19; drops open WebSockets) | `0` |
| `DEPLOY_RECREATE_CADDY` | deploy script env | `1` = recreate caddy even when its inputs are unchanged (D19) | `0` |
| `DEPLOY_COMPOSE_PROJECT` | deploy script env | Compose project (network + volume prefix, e.g. `backend_app_storage`). Only if production ever runs under another project name — the deploy aborts when the volume is missing while the app runs | `backend` |
| `DEPLOY_APP_UID` | deploy script env | uid the FPM image runs as; storage is chowned to it before every deploy | `1000` |

**Deploy-script variables (not in `.env`, D31):** `DEPLOY_MIN_FREE_GB` (default `5`) — free GB the Docker disk must have after the disk preflight's prune, else the deploy stops before pulling; `0` disables the check. `DEPLOY_WEBSITE_MIN_AGE_HOURS` (default `6`, ≥ 1) — a `petprep-website` image is pruned only when it is older than this (a concurrent website deploy keeps its fresh pull).
