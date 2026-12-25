# PetPrep — Diagrams (Mermaid)

Living diagrams of the system **as built**. Update in the same PR as the code. GitHub renders Mermaid natively; export to PNG/SVG for decks with `npx @mermaid-js/mermaid-cli -i DIAGRAMS.md`.

Legend: solid = built and deployed · dashed = planned (roadmap ID in label).

> **Terminology (time zone per pet, David 2026-11-09):** wherever a diagram below says »family timezone«, »family-local«, »family day« or »family midnight« about a pet's rule (its windows, quiet hours, midnight, step day, routines, budgets, pushes), read **the pet's effective zone** (`Pet::effectiveTimezone()` = `pets.timezone ?? families.timezone`) — the family zone unless the pet has its own. Family-wide things without a pet stay on `families.timezone`.

## 1. System context

```mermaid
flowchart LR
  subgraph Phones
    P["Parent app<br/>(Expo, dashboard)"]
    C["Child app<br/>(Expo, video HUD)"]
  end
  subgraph Hetzner["Hetzner CX23 · api.petprep.si"]
    CAD["Caddy (petprep-web)<br/>TLS · static public/ · pet media files"]
    APP["Laravel API + Filament admin<br/>PHP-FPM 8.3 + OPcache (petprep-app, M4-05b)"]
    REV[Reverb WebSockets]
    Q["Queue worker<br/>(default: fal.ai, media downloads)"]
    VOL[("app_storage volume<br/>storage/app/pet-media")]
    QB["Broadcast worker<br/>(queue: broadcasts)"]
    S["Scheduler<br/>pets:process-decay every minute"]
    PG[(PostgreSQL 18)]
    R[(Redis)]
  end
  FAL["fal.ai<br/>Nano Banana Pro image · Kling 3.0 Pro video"]
  RC[RevenueCat]
  HK["Apple Health (HealthKit) / Health Connect<br/>on the child's phone — read today's step total only"]
  P -- HTTPS --> CAD
  C -- HTTPS --> CAD
  P -- "wss · private-pet.{id}" --- CAD
  C -- "wss · private-pet.{id}" --- CAD
  CAD -- "php_fastcgi app:9000" --> APP
  APP -. "X-Accel-Redirect (signature + authz OK)" .-> CAD
  CAD -- "file_server, read-only mount" --> VOL
  CAD --> REV
  APP --> PG
  APP --> R
  Q --> PG
  S --> PG
  S -- "PetUpdated job (after commit)" --> R
  APP -- "PetUpdated job (after commit)" --> R
  R --> QB
  QB -- "Pusher HTTP API" --> REV
  Q -- "reference image + state video jobs" --> FAL
  FAL -- "signed webhook (ED25519)" --> APP
  Q -- "download result (M4-05)" --> VOL
  APP -- "exists() check" --> VOL
  FAL -- "fetch start frame (signed URL)" --> CAD
  RC -- "webhook, Bearer secret (M3-08)" --> APP
  HK -. "steps today (on-device read, M3-04/05)" .-> C
```

Runtime (M4-05b): every PHP container (app = php-fpm, reverb, queue, queue-broadcasts, scheduler) runs the same image `petprep-app` (code + `composer install --no-dev` baked in, uid 1000, caches built per container on start); Caddy runs `petprep-web` (caddy:2.8-alpine + `public/`). Video bytes never pass through PHP: Laravel only checks the signed URL and answers with an internal `X-Accel-Redirect` header, Caddy serves the file (Range, ETag) from `app_storage` mounted read-only.

## 2. Pairing (parent ↔ child) — legacy e-mail child flow (deprecated since M2-02; new profiles: §2c)

```mermaid
sequenceDiagram
  autonumber
  actor Parent
  actor Child
  participant API as Laravel API
  participant DB as PostgreSQL
  participant Q as Queue
  participant FAL as fal.ai
  Note over Parent: "Dodaj otroka" card (dashboard, or Controls)<br/>shown only while no child is paired
  Parent->>API: POST /api/parent/generate-pin (5/min)
  API->>DB: store 6-digit PIN (15 min, replaces the previous one)
  API-->>Parent: PIN → shown as "734 912" + live countdown + "Nova koda"
  Note over Parent,Child: parent tells the child the PIN<br/>(this child already signed in with e-mail — deprecated; PIN-only login: §2c)
  loop every 5 s while the PIN is valid
    Parent->>API: GET /api/parent/dashboard
  end
  Child->>API: POST /api/child/pair {pin}
  API->>DB: transaction: lock parent, link child,<br/>create UNBORN pet (Pet DNA, born_at null), consume PIN
  API-->>Child: 201 pet (born_at null, awaiting_contract, media_status=pending|disabled)
  API->>Q: GeneratePetReferenceImage (after commit)
  Q->>FAL: fal.run Nano Banana Pro (seed + DNA prompt)
  FAL-->>Q: image URL (*.fal.media)
  Q->>Q: StorePetMedia: download → our disk (M4-05)
  Q->>DB: pet_media image ready, media_status=ready
  Q-->>Child: PetUpdated "reference_image_ready" (Reverb, signed URL)
  Note over Q,FAL: then the entitled state videos — see §10a
  Parent->>API: GET /api/parent/dashboard → pet ≠ null, awaiting_contract
  Note over Parent: "Otrok je povezan!" → GET /api/user refreshes the session pet
  Note over Child,DB: unborn: no decay, hygiene events, day close or escalation;<br/>every child action except the contract → 423 contract_required
  Child->>API: POST /api/child/contract {signature} (Pogodba o odgovornosti)
  API->>DB: transaction: SELECT pet FOR UPDATE, pet_contracts row,<br/>birth: born_at = last_decay_at = last_step_reset_at = now,<br/>metrics 100 %, signed_contract row
  API-->>Child: 201 {status: accepted, state (unlocked)}
  API-->>Parent: PetUpdated "signed_contract" after commit (awaiting_contract false)
  Note over Child,DB: the dog is born — game loop runs from the signing moment (M1-07b)
```

## 2a. Family: second parent and shared pet (M2-01, ADR-012)

```mermaid
sequenceDiagram
  autonumber
  actor Mum as Parent A
  actor Dad as Parent B (new account)
  actor Kid2 as Child 2
  participant API as Laravel API
  participant DB as PostgreSQL
  Mum->>API: POST /api/parent/invite-parent (10/h)
  API->>DB: family_invites: 8-char code, 24 h, single use<br/>(A's previous unused code expires)
  API-->>Mum: 201 {code, expires_at}
  Note over Mum,Dad: code shared outside the app
  Dad->>API: POST /api/parent/join-family {code}
  alt wrong / expired / used code
    API-->>Dad: 422 invalid_code | code_expired | code_used<br/>(5 wrong in 15 min → 429)
  else B already has children or pets
    API-->>Dad: 409 family_not_empty (no merge)
  else ok
    API->>DB: transaction: lock invite, move B into A's family,<br/>delete B's empty family, used_at = now
    API-->>Dad: 200 {family {id, parents, children_count, pets_count}}
  end
  Dad->>API: POST /api/parent/generate-pin {pet_id: Rex}
  API->>DB: PIN on B (15 min), pairing_pet_id = Rex<br/>(Rex must be an active pet of this family, else 422 pet_not_joinable)
  Kid2->>API: POST /api/child/pair {pin}
  API->>DB: transaction: child → family (parent_id mirror = B),<br/>pet_caretakers (Rex, child 2, requires_contract)<br/>partial unique: child has no other active pet
  API-->>Kid2: 201 {joined_existing: true, pet: Rex (born_at unchanged), awaiting_contract: true}
  Kid2->>API: POST /api/child/pet/feed
  API-->>Kid2: 423 contract_required (only for child 2 — child 1 keeps playing)
  Kid2->>API: POST /api/child/contract {signature}
  API->>DB: pet_contracts (Rex, child 2) — no rebirth
  API-->>Kid2: 201 state (unlocked)
  Note over Mum,Kid2: every action stores actor_user_id;<br/>steps per child in pet_daily_steps, the pet's walk = sum;<br/>channel private-pet.{Rex}: both children + both parents
```

## 2b. Mobile app launch — session restore (M1-12) and start screen (M2-02)

```mermaid
flowchart TD
  L[App start] --> S["Splash 'Nalagam …'<br/>bootStatus = restoring"]
  S --> T{Token in SecureStore?}
  T -- no --> START["StartScreen<br/>'Sem otrok' / 'Sem starš'"]
  START -- "Sem starš" --> PL["ParentLoginScreen<br/>POST /api/login"]
  PL -- "role parent" --> PD
  PL -- "role child (legacy e-mail)" --> REF["logout() + 'To je otroški račun …'"] --> START
  START -- "Sem otrok" --> KP["ChildPinLoginScreen<br/>keypad, 6th digit submits"]
  KP -- "POST /api/child/pin-login<br/>(no Bearer)" --> PLR{answer}
  PLR -- "422 (any reason)" --> KPE["'Ta koda ne deluje …'<br/>digits cleared"] --> KP
  PLR -- 429 --> KPL["keypad locked<br/>countdown Retry-After"] --> KP
  PLR -- "offline / 5xx" --> KPR["'Poskusi znova'<br/>same PIN"] --> KP
  PLR -- 200 --> SAVE["save token → GET /api/user (full pet)<br/>awaiting_contract from pin-login → signIn()"]
  SAVE -- "awaiting_contract" --> CON
  SAVE -- "relogin, signed" --> HUD
  T -- yes --> U[GET /api/user]
  U -- 200 --> R{role}
  R -- parent --> PD[ParentDashboardScreen]
  R -- "child + born pet" --> HUD["ChildHudScreen<br/>(+ LockedScreen if game over / ill)"]
  R -- "child + unborn pet<br/>(born_at null)" --> CON["ContractScreen<br/>(M1-07b)"]
  CON -- "POST /api/child/contract 201 / 409<br/>→ setPet(state.pet)" --> HUD
  R -- "legacy child, no pet" --> KP
  U -- 401 --> CLR[delete token] --> START
  U -- "network / 5xx" --> OFF["Splash 'Ni povezave'<br/>token kept"]
  OFF -- "Poskusi znova" --> U
  OFF -- Odjava --> OUT
  PD & HUD & CON -- "Odjava / any later 401<br/>(e.g. parent: 'Odjavi vse naprave')" --> OUT["logout(): POST /api/logout (best effort)<br/>→ delete token → clear query cache → reset store"]
  OUT --> START
```

Parent side of §2c in the app: `FamilyChildrenCard` / "Dodaj otroka" → `AddChildScreen`: nickname + optional birth year → `POST /api/parent/children` → "Nov pes" ("Nov ljubljenček" when the catalogue offers > 1 species) → **picker** (`PetPickerStep`, M5-R04 → M5-R06-02: species tiles (skipped with one species) → plan → breed list from `GET /api/breeds` with search — paid shown locked on the free plan —, origin, age at arrival → summary; catalogue failure → today's two dogs) / "Pridruži se psu …" (no picker) → `POST /api/parent/generate-pin {child_id, pet_id? | species, breed, origin, age_stage, plan, features}` (profile all or nothing; 422 `breed_locked` / `breed_species_mismatch` / `species_unavailable` → back to the picker) → PIN + countdown; dashboard polled every 5 s until the child has a pet or one more device → "Otrok je povezan!".

## 2c. PIN-only child login (M2-02 / M2-03)

```mermaid
sequenceDiagram
  autonumber
  actor Parent
  actor Child as Child (own device, no account)
  participant API as Laravel API
  participant DB as PostgreSQL
  Parent->>API: POST /api/parent/children {display_name, birth_year?}<br/>(token ability parent)
  API->>DB: users row: role child, nickname, birth_year,<br/>email NULL, password NULL; family_user (child)
  API-->>Parent: 201 {child {id, …}}
  Parent->>API: GET /api/breeds?features[]=… (M5-R06-01 catalogue:<br/>cats only when the admin switch allows this family<br/>(M5-R06-09) + species_cat)
  Parent->>API: POST /api/parent/generate-pin {child_id, pet_id?,<br/>species?, breed?, origin?, age_stage?, plan?, features?}
  API->>DB: lock parent → child → family; mode = new_pet | join_pet | relogin;<br/>new pet: breed ∈ species (422 breed_species_mismatch), cat available<br/>(422 species_unavailable), free / paid from breed_configs.premium_unlock;<br/>revoke the child's open PIN; insert child_login_pins<br/>(HMAC-SHA256 of the PIN, 15 min)
  API-->>Parent: {pin "734 912", expires_at, mode}
  Note over Parent,Child: parent tells the child the PIN
  Child->>API: POST /api/child/pin-login {pin, device_name}<br/>(unauthenticated, 10/min per IP)
  alt locked out (≥ 10 failures from this IP or ≥ 100 overall in 15 min)
    API-->>Child: 429 too_many_attempts + Retry-After
  else no open, unexpired PIN with this HMAC
    API->>API: count failure (per IP + global)
    API-->>Child: 422 invalid_pin (same body for wrong / expired / used)
  else match
    API->>DB: transaction: lock parent → child → family → PIN row, re-check
    opt the pet is a cat and the child app lacks species_cat (M5-R06-01)
      API-->>Child: 422 app_update_required (PIN stays usable)
    end
    alt child never paired
      API->>DB: new_pet: create UNBORN pet + caretaker<br/>join_pet: caretaker of the shared pet (requires_contract)
    else child already a caretaker
      Note over API,DB: relogin: nothing re-paired
    end
    API->>DB: PIN consumed_at; token abilities ["child"];<br/>keep the newest 3 tokens of this child
    API-->>Child: 200 {token, user {id, name, role}, mode, pet, awaiting_contract}
  end
  Child->>API: POST /api/child/contract (Bearer, ability child) → birth (M1-07b)
  Parent->>API: DELETE /api/parent/children/{id}/tokens<br/>(lost phone: all devices signed out, open PIN revoked)
```

Token abilities (M2-03): `/api/parent/*` → `ability:parent`, `/api/child/*` → `ability:child`, then the policies (role + family). Tokens issued before M2-02 carry `*` and pass the ability check; the policies still keep the roles apart.

## 2c′. Profile switching on one phone (M2-11, David 2026-10-14)

```mermaid
sequenceDiagram
  autonumber
  actor Parent
  participant App as Mobile app (one phone)
  participant API as Laravel API
  participant DB as PostgreSQL
  Parent->>App: Pregled → »Igraj kot {ime}« (child with a pet)
  App->>API: POST /api/parent/children/{child}/device-session {device_name, features}<br/>(parent token, throttle 20/min per parent)
  API->>DB: lock parent → child → family; child of this family? has a pet?<br/>(404 child_not_found / 409 no_pet)
  API->>DB: keep this parent's newest 2 shared tokens of the child<br/>create child token "shared:p{parent}:{model}" (ability child)<br/>prune own devices to 3 (shared tokens not counted)
  API-->>App: 200 = PIN re-login body {token, abilities [child], user, mode relogin, pet, awaiting_contract}
  App->>App: store the child session (SecureStore), make its token active<br/>(a failed write aborts here — the parent stays signed in)
  App->>API: POST /api/logout (parent token) — the parent token is revoked on the switch<br/>(failed → queued, retried at app start / foreground)
  Note over API,DB: the parent's push row goes with its token (FK cascade)
  App->>API: POST /api/devices (child token, same Expo token)
  App->>App: child HUD (only the child token on the phone)
  Note over App,API: back to the parent = a real parent re-login (password or Google / Apple);<br/>parent pushes only while the parent is signed in; steps count only for the active profile (app-side windows)
```

## 2c″. The app during a backend deploy (M5-F13, 2026-10-14)

```mermaid
sequenceDiagram
  autonumber
  participant App as Mobile app (child HUD / parent)
  participant Store as serverStatusStore
  participant API as Laravel API (Caddy → PHP-FPM)
  participant WS as Reverb
  Note over API: deploy: artisan down --retry=15
  App->>API: GET /api/child/pet (or any request)
  API-->>App: 503 {message} + Retry-After: 15
  App->>Store: noteOutageFailure(maintenance, 15 s) → banner »Posodabljamo PetPrep — takoj smo nazaj.«
  Note over App: last data stays on screen · query retries after Retry-After (≤ 6×)<br/>care actions: one request, »Poskusi čez trenutek«, never re-sent by the app
  WS--xApp: socket closed (Reverb restarts)
  Note over App,WS: pusher-js reconnects by itself, re-subscribes on connected
  App->>API: POST /api/broadcasting/auth
  API-->>App: 503 / 502 / network error → withOutageRetry (Retry-After / 2–30 s, ≤ 20×)
  loop every 3–30 s while the banner shows (foreground)
    App->>API: GET /up
    API-->>App: 503 (still updating)
  end
  Note over API: artisan up
  App->>API: GET /up
  API-->>App: 200
  App->>Store: noteServerAnswered → banner hides
  App->>API: invalidateQueries (active) → fresh state
  App->>API: POST /api/broadcasting/auth → 200 → subscribed again
  App->>API: onResubscribed → refetch pet state / dashboard (broadcasts of the gap)
```

## 2d. Parent self-registration (M2-10a, 2026-10-05)

```mermaid
sequenceDiagram
  autonumber
  actor Parent
  participant App as Mobile app
  participant API as Laravel API
  participant DB as PostgreSQL
  Parent->>App: StartScreen "Sem starš" → ParentLoginScreen<br/>"Nimate računa? Registracija" → ParentSignupScreen
  Parent->>App: name, e-mail, password + repeat, ☑ terms + privacy
  App->>App: validateSignup (same rules as the backend)<br/>timezone = Intl resolvedOptions().timeZone
  App->>API: POST /api/register {name, email, password, password_confirmation,<br/>timezone, accept_terms: true, device_name}<br/>(no Bearer; throttle 5/min + 20/h per IP)
  alt throttled
    API-->>App: 429 + Retry-After → "poskusite znova čez N min"
  else invalid / e-mail taken (lower(email), case-insensitive)
    API-->>App: 422 {errors, codes: {field: code}} → Slovenian message per code
    Note over App,API: timezone_invalid → the app retries ONCE without timezone<br/>(aliases like Etc/UTC, Asia/Calcutta are already canonicalised by the server;<br/>unknown valid zones → Europe/Ljubljana)
  else ok
    API->>DB: transaction: users (role parent, email lower case,<br/>password hash, timezone, terms_accepted_at, terms_version)<br/>lost race on users_email_(lower_)unique → 422 email_taken<br/>→ families (timezone) + family_user (parent)<br/>→ personal_access_tokens (abilities ["parent"])
    API-->>App: 201 {token, abilities, user, pet: null, awaiting_contract: null}
    App->>App: SecureStore token → appStore.signIn()
    App->>API: GET /api/parent/dashboard (ability parent)
    API-->>App: empty family → "Dodaj otroka" (§2c)
  end
```

E-mail verification + forgotten password (M2-10b, 2026-12-06): 6-digit codes by e-mail, typed into the app — §2d″. Apple / Google sign-in: §2d′.

## 2d″. E-mail verification + forgotten password (M2-10b, 2026-12-06)

Service e-mails to parents (M6-S20, 2026-12-24):

```mermaid
flowchart LR
  T[emails:lifecycle every 15 min] --> SW{switch lifecycle_emails<br/>off · test families · everyone}
  SW -- on, 08–20 family time --> K[trial ending · trial ended<br/>nobody cared 24 h · challenge finished]
  K -->|verified address, not switched off,<br/>once per parent + event| Q[(lifecycle_emails + outbound_emails)]
  Q --> S[emails:send every minute] --> C{stillApplies?<br/>switch, family, opt-out, news}
  C -- no --> X[cancelled]
  C -- yes --> W{08–20 family time?}
  W -- no, wait for 8:00 --> Q
  W -- yes --> M[SMTP, List-Unsubscribe]
  M --> O[signed opt-out page] --> U[(users.lifecycle_emails_off_at)]
```

```mermaid
sequenceDiagram
  participant App
  participant API
  participant DB
  participant Q as emails:send (every minute)
  participant SMTP as mail.datavallis.com
  Note over App,API: sign-up (§2d) → EmailVerificationService::send()<br/>(also POST /api/parent/email/verification — 1 / min, 5 / h per account)
  API->>DB: auth_codes (HMAC of the code, 24 h, 5 tries) + outbound_emails<br/>(HTML with a placeholder, code only in encrypted `secret`)
  Q->>DB: claim row · code still live? (else cancelled)
  Q->>SMTP: e-mail in the Accept-Language language (15 locales) · secret wiped
  App->>API: POST /api/parent/email/verify {code}
  API->>DB: consume code (row lock) → users.email_verified_at
  API-->>App: 200 {email_verified: true} | 422 code_invalid / code_expired
  Note over App,API: forgotten password (public)
  App->>API: POST /api/password/forgot {email}
  API-->>App: always 202 (code only for a parent WITH a password, not superadmin; 30 min)
  App->>API: POST /api/password/reset {email, code, password ×2}
  API->>DB: consume code → new password · delete all tokens · clear login lockout · email verified
  API-->>App: 200 | 422 code_invalid (wrong / expired / unknown — one answer)
  App->>API: POST /api/login (new password)
```

## 2d′. Parent sign-in with Google / Apple (M2-10c, 2026-10-13)

```mermaid
sequenceDiagram
  autonumber
  actor Parent
  participant App as Mobile app
  participant P as Google / Apple SDK
  participant API as Laravel API
  participant K as Provider JWKS
  participant DB as PostgreSQL
  Parent->>App: "Nadaljuj z Googlom" / "Nadaljuj z Apple"
  App->>P: sign in (Apple: nonce = sha256(raw nonce))
  P-->>App: id_token (JWT, RS256) [+ Apple: name, first time only]
  App->>API: POST /api/auth/social {provider, id_token, nonce (raw, Apple),<br/>name?, timezone, terms_accepted?} (throttle 10/min + 30/h per IP)
  alt no client id configured
    API-->>App: 503 provider_disabled
  else
    API->>K: GET keys (cached by max-age; unknown kid → one re-fetch / min; 5 s timeout)
    K-->>API: JWKS (or failure → 503 provider_unavailable)
    API->>API: RS256 signature, iss, aud ∈ our client ids, exp/iat (60 s leeway),<br/>Apple nonce == sha256(raw) — else 401 invalid_token
    API->>DB: transaction: find (provider, sub) in user_social_accounts<br/>(Apple after an app transfer: else by the token's transfer_sub claim → switch the link to the new sub)
    alt linked
      API->>DB: token (ability parent)
      API-->>App: 200 {token, user, …, created: false}
    else e-mail belongs to an account WITH a password
      API-->>App: 409 email_in_use → "Prijavite se z e-pošto in geslom"
    else password-less parent, but e-mail not authoritative (Google non-Gmail without hd, unverified)<br/>or the account already has another identity of this provider
      API-->>App: 409 email_link_unavailable → "uporabite drug način prijave"
    else e-mail belongs to a password-less parent and the provider is authoritative for it
      API->>DB: link (provider, sub) + token
      API-->>App: 200 {…, created: false}
    else no account and terms_accepted ≠ true
      API-->>App: 422 terms_required (nothing written) → terms checkbox → retry same id_token
    else no account
      API->>DB: users (parent, password null, authoritative e-mail or null, terms_accepted_at)<br/>+ families + family_user + user_social_accounts + token
      API-->>App: 200 {token, abilities ["parent"], user {…, has_password, linked_providers}, pet: null, created: true}
    end
  end
```

### Apple token revocation on account deletion (M2-10c, App Store 5.1.1(v))

```mermaid
sequenceDiagram
  autonumber
  actor Parent
  participant App as Mobile app
  participant API as Laravel API
  participant DB as PostgreSQL
  participant Q as Queue worker
  participant A as appleid.apple.com
  Parent->>App: "Izbriši račun" → Sign in with Apple again
  App->>API: POST /api/parent/account/delete {confirm, provider: apple,<br/>id_token, nonce, authorization_code}
  API->>A: JWKS (cached) — verify fresh linked Apple token
  API->>DB: transaction: delete account (+ family if last parent)
  API->>Q: RevokeAppleTokenJob(code, aud of the verified Apple token, Apple sub)<br/>queue auth, after commit, encrypted payload
  API-->>App: 200 {status: deleted}
  alt no APPLE_SIGN_IN_PRIVATE_KEY
    Q->>Q: log warning, no HTTP
  else key configured
    Q->>Q: client_secret = ES256 JWT (team id, key id, bundle id)
    Q->>A: POST /auth/token {client_id, client_secret, code, grant_type}
    alt invalid_grant (code > 5 min / used)
      A-->>Q: 400 → info log, stop (other refusals → error log)
    else ok
      A-->>Q: id_token + refresh_token (or access_token)
      Q->>Q: id_token sub == deleted parent's Apple sub? else error log, stop
      Q->>A: POST /auth/revoke {client_id, client_secret, token, token_type_hint} (3× in place)
      opt still unavailable
        Q->>Q: RevokeAppleRefreshTokenJob(token) — 5 tries, 1 / 5 / 15 / 60 min
      end
    end
  end
```

Children never use this path (403 `not_a_parent` for a child's e-mail). A password-less parent confirms deletions (§2e) with `{provider, id_token, nonce?}` of a linked provider issued ≤ 10 min ago instead of a password (else 422 `reauth_required`).

## 2e. Account deletion and data export (M2-08, 2026-10-05)

```mermaid
flowchart TD
  A[Parent: Nadzor → Račun<br/>&quot;Izbriši račun&quot;] --> B[App explains consequences<br/>password + types IZBRIŠI]
  B --> C[POST /api/parent/account/delete<br/>password, confirm: true<br/>5 wrong passwords / 15 min per user, scope account]
  C -->|wrong password| E1[422 invalid_password<br/>nothing deleted]
  C -->|superadmin| E2[403 superadmin_protected]
  C --> T[DB::transaction, 3 attempts<br/>lock all parent rows → all child rows id order → family row → pet rows]
  T --> Q{another parent<br/>in the family?}
  Q -->|yes| P[remove only this parent<br/>hand over mirrors: children.parent_id,<br/>quiet_hours.parent_id, legacy pets.user_id → other parent<br/>its legacy pets in other families → deleted<br/>delete own invites, membership, tokens, sessions, user]
  Q -->|no: last parent| F[purge family + orphaned legacy children<br/>+ the parents legacy pets anywhere<br/>ledger: pet_id / pet_media_id → null, cost kept<br/>pets → cascades: activities, contracts + signatures,<br/>caretakers, steps, walks, routines, periods,<br/>hygiene events, PINs, media slots<br/>quiet hours, PINs, invites, memberships,<br/>tokens, sessions, users, family]
  P --> L[audit log line<br/>family id + counts, no PII]
  F --> L
  L --> K[COMMIT]
  K --> J[after commit: DeletePetMediaFiles job<br/>pet_media disk dirs of the deleted pets<br/>(on s3 also their local leftovers, M4-05)<br/>idempotent, skips pets that still exist]
  K --> R[200 status deleted, scope family / parent]
  R --> O[App: logout revoke=false<br/>→ StartScreen]
```

```mermaid
flowchart TD
  C1[Parent: Otroci → &quot;Izbriši profil&quot;<br/>password + IZBRIŠI] --> C2[DELETE /api/parent/children/:child<br/>another family / not a child → 404 child_not_found]
  C2 --> C3[transaction x3 attempts: lock all parents → all children id order<br/>→ family → the child's pets; wrong password: 5 failures / 15 min, scope child]
  C3 --> C4{per pet: other caretakers?}
  C4 -->|no: sole caretaker| C5[delete pet + all its data<br/>files after commit]
  C4 -->|yes: shared| C6[pet stays; pets.user_id → next caretaker<br/>caretaker row → TOMBSTONE: user_id null, started_at kept, ended_at now<br/>so siblings' past fair share / Care Score is unchanged<br/>child's contract + step rows go<br/>activities / routines keep actor_user_id = null<br/>PetUpdated caretaker_removed after commit]
  C5 --> C7[delete PINs, membership, tokens, child user]
  C6 --> C7
```

Late work after a deletion is harmless: queued `GeneratePetReferenceImage` / `SubmitPetStateVideo` / `StorePetMedia` find no pet / slot and return (a download that finishes after the deletion removes its file and the pet directory); a late fal webhook matches the ledger row whose slot is gone → **200 "Superseded."**; the decay tick, escalation and routine ledger skip pet ids whose row disappeared under the lock.

```mermaid
sequenceDiagram
  autonumber
  actor Parent
  participant App as Mobile app
  participant API as Laravel API
  Parent->>App: Račun → "Izvozi moje podatke"
  App->>API: GET /api/parent/account/export (throttle 3/h per user)
  alt more than privacy.export_max_rows history rows
    API-->>App: 413 export_too_large
  else ok
    API-->>App: 200 JSON (Content-Disposition: attachment; Cache-Control: no-store)<br/>family, parents, children, quiet hours, invites, pets with history,<br/>contracts incl. signature, scores, signed media URLs (~1 h)<br/>never: password hashes, tokens, PIN hashes, invite codes, fal URLs
    App->>Parent: system share sheet (pretty JSON as text, title petprep-izvoz-DATE.json)
  end
```

## 3. Game loop tick (every minute)

```mermaid
flowchart TD
  T([Scheduler tick]) --> IDS["Load IDs of active, born pets<br/>(unborn = born_at null are skipped, M1-07b)"]
  IDS --> L{{For each pet: transaction + row lock}}
  L --> RC{"Illness over?<br/>(illness_until ≤ now)"}
  RC -- yes --> REC["Fresh start at illness_until:<br/>hygiene 100 %, neglect clocks restart,<br/>escalation 0"]
  RC -- no --> F
  REC --> F{Frozen?<br/>hard stop · ill · game over}
  F -- yes --> FC["Advance last_decay_at<br/>(no catch-up, neglect clocks paused)<br/>midnight: close day, no walk illness"]
  F -- no --> SEG["Split elapsed time since last_decay_at<br/>into normal / quiet segments<br/>(pet zone = own or family, DST-aware)"]
  SEG --> D["Decay from breed_configs:<br/>hunger 8|12 %/h · thirst 10|15 %/h<br/>quiet hours ×0.10<br/>hunger floor 25 % (config/feeding.php) while the last<br/>child meal window is fed — until the next one opens"]
  D --> MN{"New pet-local day?<br/>(Pet::effectiveTimezone)"}
  MN -- yes --> RS["Close yesterday: pet_daily_walks row<br/>energy showed 0 % → walk_illness_due_at<br/>= end of the night's quiet hours<br/>Steps → 0, energy → 0 %"]
  MN -- no --> HS
  RS --> HS["Schedule today's hygiene events<br/>(poops_per_day, outside quiet hours)<br/>+ M5-R02: decide today's chewing<br/>(walk missed yesterday · teething roll)<br/>+ M5-R05: decide today's play invitations,<br/>expire old ones (mood only, §5f)"]
  HS --> HA{"Pending poop / chewing in<br/>(last_decay_at, now]?"}
  HA -- yes --> H0["Hygiene → 0 %<br/>zero_since = event time"]
  HA -- "no / skipped" --> AC
  H0 --> AC{"M5-R02: puppy bladder clock<br/>due in (last_decay_at, now]?"}
  AC -- yes --> A0["Accident at the due instant<br/>(after the night: night end + 30 min)<br/>hygiene → 0 % · clock restarts"]
  AC -- no --> Z
  A0 --> Z
  Z["Zero tracking (hunger · thirst · hygiene — not energy)<br/>& pet_state on displayed (rounded) values"] --> W{Displayed value changed?}
  W -- yes --> B["Save + PetUpdated::afterCommit<br/>(job on 'broadcasts' queue, never throws)"]
  W -- no --> QS[Save quietly]
  B --> E
  QS --> E
  FC --> E[Escalation service]
```

## 4. Escalation & neglect

```mermaid
stateDiagram-v2
  [*] --> Unborn: pairing (PIN)
  Unborn --> OK: contract signed = birth<br/>(born_at = now, metrics 100 %)
  note left of Unborn: waiting for the contract —<br/>no decay, no hygiene events,<br/>no day close, no escalation;<br/>actions 423 contract_required
  OK --> Phase1: displayed hunger / thirst / hygiene ≤ 30 %<br/>(energy is off the ladder: separate daily walk reminder)
  Phase1 --> Phase2: ≤ 10 %
  Phase2 --> Phase3: hunger / thirst / hygiene 0 % for > 1 h outside quiet hours<br/>(parent alarm — never from energy)
  Phase1 --> OK: all ≥ 31 %
  Phase2 --> OK: all ≥ 31 %
  Phase3 --> Ill: hygiene 0 % ≥ 6 h<br/>(counted outside quiet hours only)
  OK --> Ill: no walk yesterday (energy showed 0 % at midnight)<br/>→ ill from the end of the night's quiet hours
  Ill --> OK: after 12 h lockout<br/>hygiene 100 %, clocks reset (fresh start)
  Phase3 --> GameOver: hunger / thirst / hygiene 0 % ≥ 24 h
  GameOver --> [*]: parent reset (M2-07)
  note right of Ill: frozen — no decay, no hygiene events,<br/>neglect clocks paused, actions refused.<br/>Recovery: hygiene 100 %, every running<br/>neglect clock restarts at recovery,<br/>hunger / thirst unchanged (David 2026-10-03)
  state HardStop
  OK --> HardStop: parent hard stop
  HardStop --> OK: parent lifts (clocks resume)
```

### Daily walk rule (energy, David 2026-10-03)

```mermaid
flowchart LR
  M([Family-local midnight<br/>tick or first step sync]) --> R["pet_daily_walks row<br/>steps · goal · achieved"]
  R --> Q{"Yesterday's energy<br/>showed 0 %?"}
  Q -- "no, goal reached" --> OKD[Walk done]
  Q -- "no, below goal" --> MISS[Missed goal — recorded only]
  Q -- yes --> X{"Birth day · frozen at midnight ·<br/>more than one midnight passed?"}
  X -- yes --> NONE[No illness]
  X -- no --> DUE["walk_illness_due_at =<br/>end of the night's quiet hours<br/>(e.g. 06:00)"]
  DUE --> FZ{"Frozen when due?"}
  FZ -- yes --> DROP[Dropped]
  FZ -- no --> ILL["Illness 12 h<br/>(same mechanism as hygiene)"]
  R --> RST["Steps → 0, energy → 0 %<br/>(= today's walk not done yet, not neglect)"]
```

## 5. Child actions (M1-07: `/api/child/pet/*`, `/api/child/contract`)

### 5a. Feed / water / clean / contract

```mermaid
sequenceDiagram
  autonumber
  actor Child
  participant App as Child app
  participant API as ChildPetController
  participant S as PetActivityService
  participant C as CareScheduleService
  participant DB as PostgreSQL
  Child->>App: taps Feed (or Water / Clean / signs contract)
  App->>API: POST /api/child/pet/feed (Bearer, child token)
  API->>API: ChildPetRequest → PetPolicy (child only, else 403)<br/>currentPet() (none → 404 no_pet)
  API->>S: feed(pet)
  S->>DB: BEGIN · SELECT pet FOR UPDATE
  S->>S: illness over? → fresh start (recoverFromIllnessIfDue)
  alt game over / inactive / hard stop / contract required (unborn) / ill
    S-->>API: LOCKED + reason → 423 {reason, locked_until, state}
  else
    S->>S: catch up decay since last tick (PetDecayService::catchUpLocked)
    alt hygiene shows 0 %
      S-->>API: REFUSED needs_cleaning → 422
    else
      S->>C: feeding(pet, breed, now) — windows in family tz,<br/>last fed_pet row in activities_log
      alt outside window / already fed in this window
        S-->>API: REFUSED + next window start → 422 {reason, next_allowed_at}
      else
        S->>DB: hunger 100 %, hunger_zero_since null, pet_state<br/>fed_pet row (value = hunger before)
        S-->>API: ACCEPTED → 200 {status, state}
      end
    end
  end
  S->>DB: COMMIT
  S-->>App: one PetUpdated after commit ("fed_pet",<br/>or "metric_changed" if only the catch-up changed what shows)
  Note over S,C: M5-R16: state.feeding.digesting_until = last meal + breed meal_exercise_gap_minutes<br/>(Cane Corso / Dobermann / Boxer 60 min; else null) — a warning only, steps still count
  Note over S,C: Water (M5-F11, no daily cap): same flow, CareScheduleService::water —<br/>live thirst (DecayMath) shows ≤ water_refill_below AND ≥ water_min_gap_minutes real minutes<br/>since the last refill (also across midnight) → thirst 100 %, watered_pet row;<br/>else 422 water_too_soon, next_allowed_at = later of gap end and forecast threshold minute
  Note over S,DB: Clean: settles due hygiene events, hygiene 100 %, cleaned_poop row (no window).<br/>Contract: allowed while contract_required; once per pet → pet_contracts row + signed_contract row → 201<br/>(unborn pet: birth in the same transaction, M1-07b); again → 409
```

### 5b. Step sync

```mermaid
sequenceDiagram
  autonumber
  actor Child
  participant App as Child app
  participant API as ChildPetController
  participant S as PetActivityService
  participant DB as PostgreSQL
  Child->>App: walks with the phone
  App->>API: POST /api/child/pet/steps {steps_today, source, recorded_at}
  API->>S: recordSteps(pet, steps_today, recorded_at)
  S->>DB: BEGIN · SELECT pet FOR UPDATE
  alt hard stop / ill / game over
    S-->>API: LOCKED (→ 423)
  else
    S->>S: new local day → close yesterday (walk row,<br/>maybe walk illness), steps → 0
    S->>S: increment = steps_today − stored (≤ 0 → UNCHANGED)<br/>cap at 200/min since last sync or local midnight
    S->>DB: steps, energy = min(100, steps/goal)<br/>walked_pet row only when the goal is first reached
    S-->>API: ACCEPTED / CAPPED / REJECTED / STALE
  end
  API-->>App: 200 {status, accepted_steps, steps_today, energy_level, state} (423 when locked)
  S-->>App: PetUpdated "walked_pet" after commit (Reverb)
```

### 5b′. Where the phone's step total comes from (M3-04 / M3-05 / M3-06)

Sources overlap (one walk is seen by the motion sensor AND the health store), so the app sends the **maximum**, never the sum. Only the number leaves the phone.

```mermaid
flowchart TD
  T([Trigger: HUD mount · foreground ≤ 1/min · every 5 min ·<br/>»Osveži« / overlay closed · iOS background task ~15 min+]) --> D["Family day: familyCalendar(state.timezone)<br/>window = [family midnight, now]"]
  D --> H{Health connected?<br/>iOS: Health sheet answered<br/>Android: READ_STEPS granted}
  H -- yes --> HR["HealthKit statistics cumulativeSum (StepCount)<br/>or Health Connect aggregate (Steps)<br/>de-duplicated phone + watch; throws → no reading"]
  H -- "no / denied / not installed" --> X[no health reading]
  D --> P{Motion permission?}
  P -- "iOS yes" --> PI["CoreMotion history since family midnight"]
  P -- "Android yes" --> PA["Live counter per child (app open only)"]
  P -- no --> Y[no sensor reading]
  HR --> M["max(readings) — on a tie the health source"]
  X --> M
  PI --> M
  PA --> M
  Y --> M
  M --> C{"total > server my_steps_today<br/>of the same family day?"}
  C -- no --> N[nothing sent]
  C -- yes --> POST["POST /api/child/pet/steps<br/>{steps_today, source: healthkit | health_connect | pedometer, recorded_at ±HH:MM}"]
  POST --> SRV["Server (§5b): max per child per day,<br/>≤ 200 steps/min since the last accepted sync<br/>→ hours-long catch-up after a closed app is accepted"]
```

Background (iOS only): `expo-background-task` registered by the child HUD once Apple Health is connected, unregistered on logout; the task restores the token, `GET /api/child/pet` (zone, lock, server count), reads as above, posts. Android has no background read (Health Connect would need `READ_HEALTH_DATA_IN_BACKGROUND`); its history is caught up on the next app open.

### 5c. Child app: action ↔ cache ↔ Reverb (M1-13 / M1-14 / M1-15 / M1-16)

```mermaid
sequenceDiagram
  autonumber
  actor Child
  participant HUD as ChildHudScreen
  participant Q as TanStack cache ['child','pet']
  participant API as Laravel API
  participant Rev as Reverb (private-pet.{id})
  participant Store as appStore (lock / contract)

  HUD->>API: GET /api/child/pet (useChildPet)
  API-->>Q: state → normalizeChildState (server_time)
  Note over HUD,Rev: wsStatus ≠ connected (not subscribed yet / dropped / 403)<br/>→ refetch every 10 s; connected → no polling
  Child->>HUD: taps Hrani (enabled only if feeding.can_feed)
  HUD->>Q: cancel in-flight GET · optimistic hunger 100 %
  HUD->>API: POST /api/child/pet/feed
  alt 200 accepted / unchanged
    API-->>Q: replace with response.state · toast "Njam! Kuža je sit."
  else 422 refused (outside_feed_window, water_too_soon, needs_cleaning …)
    API-->>Q: replace with error.state (rollback) · toast "Kuža bo lačen spet ob 17:00."<br/>(next_allowed_at in state.timezone)
  else 423 locked (hard_stopped / ill / game_over / inactive / contract_required)
    API-->>Q: replace with error.state
  else offline / 5xx / 429 (no state)
    HUD->>Q: restore previous view · toast "Ni povezave …"
  end
  Rev-->>HUD: .pet.updated {…, emitted_at}
  HUD->>Q: applyBroadcast — drop if emitted_at < last emitted / snapshot;<br/>else metrics + lock flags; non-tick or lock change → refetch GET
  Q-->>Store: lockStateFromView → setLockState(hard_stop | illness | game_over | inactive, until, tz)<br/>awaiting_contract → setAwaitingContract(true)
  Store-->>HUD: AppNavigator: LockedScreen over the HUD (unlocks live) · ContractScreen instead of the HUD
  Note over HUD,Q: timer at the earliest of next window start, current window end,<br/>water next_allowed_at, next family midnight → refetch GET (also while live)
  Note over HUD,Q: M5-R16: while feeding.digesting_until is ahead → "Počakaj s sprehodom" note<br/>(HUD + walk screen); hidden by a local timer at that instant, no refetch
  loop on mount (sensor granted or Health connected), on foreground (≤ 1/min), every 5 min, on walk overlay close
    HUD->>API: POST /api/child/pet/steps {steps_today, source, recorded_at ±HH:MM}<br/>max of Apple Health / Health Connect and the sensor (iOS: CoreMotion since the FAMILY midnight · Android: live counter per child), family day — only if > my_steps_today of that family day (§5b′)
    API-->>Q: replace with response.state (any status; 423 too)
  end
```

### 5d. Behaviour events (M5-R02, David 2026-10-06)

Puppy bladder clock and "Pelji ven" (2-month puppy = 2 h; quiet hours school 08–13, bedtime 22–06):

```mermaid
sequenceDiagram
  autonumber
  participant C as Child app
  participant API as Laravel API
  participant B as BehaviourEventService
  participant T as Decay tick (every minute)
  Note over B: only pets with behaviour_events_enabled (app sent generate-pin features ["behaviour_events"], PR #42)<br/>clock start = max(take-out / accident / end of freeze, birth, local midnight)<br/>due = start + hold hours counted ONLY outside quiet hours · tick gap > 5 min → no accident, clock restarts<br/>morning rule (David 2026-11-08): start before the night's last 60 min → due = min(due, night end + 30 min)<br/>evening rule (David 2026-11-26): start before bedtime − 120 min and due ≥ bedtime → deadline = bedtime, accident = night end (no midnight restart)
  Note over B: night 22–06, clock restarted at midnight → due 06:30 (not 06:00 + 2 h → school → 13:00)
  Note over C,API: before 20:00 the payload's take_out.window_starts_at (20:00) is ahead → card »Pred spanjem ven — med 20:00 in 22:00«;<br/>a take-out then keeps kind evening (toast »… ga pelji ven še enkrat«); optimistic take-out never recomputes the deadline (2026-11-27)
  T->>C: 20:00 (bedtime 22:00 − 120 min) evening deadline → push take_out_reminder metric evening:<date> (once per day, body »… najkasneje ob 22:00«)
  T->>C: 06:00 first tick after the night → push take_out_reminder (caretaker children, once per day)
  C->>API: POST /api/child/pet/take-out (06:20)
  API->>B: catch-up (a due accident happens first) · puppy? else 422 take_out_not_needed
  B-->>API: clock start = 06:20 (after the night) → normal hold → due 13:20 (100 min before school + 20 min after)
  API-->>C: 200 {status: accepted, state.behaviour.take_out {hold_hours: 2, next_due_at: 13:20}}
  T->>B: 13:21 — due passed, no take-out
  B->>B: accident at 13:20 (applied) · clock restarts at 13:20 · timeline row pet_accident
  T-->>C: PetUpdated {hygiene 0, behaviour.scene: accident, active_events[accident, due 15:20]}
  C->>API: POST /api/child/pet/clean (≤ 15:20 = done routine, later = missed)
```

Chewing and how each mess is resolved:

```mermaid
flowchart TD
  M([Family-local midnight closes the day]) --> W{"Yesterday's walk routine<br/>missed? (ledger)"}
  W -- yes --> CH["One chewing event today<br/>(random minute outside quiet hours)"]
  W -- no --> TE{"Teething puppy<br/>(age 3–6 months)?"}
  TE -- yes --> R{"Seeded roll < chewing_chance_per_day<br/>(0.5 · unverified proposal)"}
  R -- yes --> CH
  R -- no --> N([No chewing today])
  TE -- no --> N
  CH --> AP["At its time (not in a freeze / quiet hours):<br/>hygiene → 0 % · pet_chewed row"]
  AP --> RC["POST /child/pet/resolve-chewing<br/>'Pospravi in daj igračo'<br/>(new build: box + chew toy game first)"]
  P["Poop · puppy accident"] --> CL["POST /child/pet/clean<br/>(cleaning game — new build: bag / cloth)"]
  RC --> H{"Any other mess open?"}
  CL --> H
  H -- no --> OK["Hygiene 100 %"]
  H -- yes --> STAY["Hygiene stays 0 %<br/>(feed / water refused: needs_cleaning)"]
  RC -. "≤ 2 h outside quiet hours" .-> DONE["clean routine done<br/>(event_kind accident / chewing / poop)"]
  CL -. "≤ 2 h outside quiet hours" .-> DONE
```

### 5e. Training mini-game (M5-R03, David 2026-10-06)

The server picks the schedule and scores; the app receives the schedule and reports tap offsets — a modified app could fake taps (budget caps the gain, < 150 ms reactions are too early, uniform latencies are logged).

```mermaid
sequenceDiagram
  autonumber
  participant C as Child app
  participant API as Laravel API
  participant T as TrainingService
  participant DB as PostgreSQL
  Note over T: only pets with training_enabled (profile + generate-pin AND pin-login features ["training"])<br/>legacy / older-app pets → 422 training_not_available · locks (423) are checked first
  C->>API: POST /api/child/pet/training/start {command: sit, rules?: 2}
  API->>T: lock pet · decay missed days · expire stale sessions
  T->>DB: one active session per pet? daily budget (7 min, David 2026-10-28) left for the pet's LONGEST session (58–70 s, by its stored clip lengths)?
  T->>DB: every school phase clip of the pet shown? (GameMediaReadiness::SCHOOL — David 2026-10-28; pets without school clips: yes)
  alt running session / clips not ready / budget used
    API-->>C: 422 training_session_active (next = expires_at) / media_not_ready (school locked, no time) / training_daily_budget_used (next = midnight)
  else ok
    T->>DB: pet_training_sessions (active, schedule 2026-10-28: 6 cues, obeys? 50→90 % by progress,<br/>perform_at = cue + 0.3–1.5 s, obey_at = perform_at + stored performing length P,<br/>release_at = window end, next cue = release_at + release length R + 0.7 s; ignored cue 4.5 s)
    Note over T: rules 2 (GAMES_SPEC §4.1, David 2026-10-30): 2 rounds × 3 cues, +2.5 s break after cue 3,<br/>R = mask 1.2 s (no release clip) · schedule.rules_version 2 + rounds[] / round_breaks_ms
    API-->>C: 200 {session {id, trials[{cue_at_ms, obeys, perform_at_ms, obey_at_ms, window_end_ms, release_at_ms}], praise_window_ms 1500, duration_ms, ends_at, expires_at<br/>+ v2: rules_version, mask_ms, round_break_ms, round_breaks_ms, rounds}, state (training.treat_token)}
    API-->>C: PetUpdated training_started (summary.session_active)
  end
  Note over C: app plays the ~60 s timeline: "Sedi!" at each cue,<br/>dog obeys (or not), child taps "Pohvali" → offsets in ms
  C->>API: POST /api/child/pet/training/finish {session_id, taps[ms], ended_after_round?: 1}
  API->>T: same child? ends_at − 2 s ≤ now < expires_at? every tap ≤ duration?<br/>v2 early end: round 1 end − 2 s ≤ now ≤ round 2 start + 2 s (later → 422 training_round_two_started; v1 → 422 training_session_not_over)
  T->>T: score(): first tap per cue → in_time / too_early / too_late / no_praise · waited / praised_without_obeying
  T->>DB: progress += in_time × per_success × breed multiplier (BC 2, mutt 1) × pet factor (mutt 0.8–1.2) × 8 / trials (6 → 8/6) · cap 100
  alt full session
    T->>DB: activities_log trained_pet (actor child) = today's training routine
  else v2 early end after round 1 (Š3)
    T->>DB: round 1 scored only · duration_ms = clamp(elapsed, round 1 end, duration) (budget + fair share) · NO trained_pet row (no routine)
  end
  alt learned now (school milestone 2026-11-28: before < 99.5 ≤ after, skill.learned_at null)
    T->>DB: pet_training_skills.learned_at = now (once) · activities_log command_learned (actor child, value = command code 1–4)
    T->>DB: push_notifications command_learned → parents only, once per pet + command<br/>(queued after commit · held over quiet hours · sent even if the pet is locked at delivery)
  end
  Note over API,T: retried finish of a completed session → 200 unchanged, same result;<br/>command_learned recomputed read-only (learned_at = this session's finished_at) — no second row / push
  API-->>C: 200 {result {trials[outcome], successes, progress_before, progress_after<br/>+ v2: rules_version, ended_after_round, counts_for_routine}, command_learned {command, learned_at} | null, state} + PetUpdated trained_pet
```

Routine, decay and effects:

```mermaid
flowchart TD
  D([Family-local day]) --> Q{"Completed session<br/>(trained_pet row)?"}
  Q -- yes --> DONE["training routine done<br/>(credited to that child — fair share)"]
  Q -- no --> EX{"Birth day, or hard stop / vet / game over<br/>≥ 50 % of the day's non-quiet time?"}
  EX -- yes --> NONE["not expected · no decay"]
  EX -- no --> MISS["missed at midnight → Care Score"]
  MISS --> DEC["next tick: every command below learned −2 points<br/>(never below 0; learned = shown 100 % never drops — David 2026-11-11)"]
  P["potty progress"] --> ACC["puppy hold runs out:<br/>P(asks to go out) = 0.75 × progress (proposal, S47)<br/>→ no accident, clock restarts"]
  PL["place progress"] --> CHW["teething chewing chance × (1 − 0.5 × progress)<br/>(proposal, S33) · chewing after a missed walk unchanged"]
```

### 5f. Play & cuddle (M5-R05, David 2026-10-07 / 2026-10-08)

Mood and video only — nothing here reaches a metric, routine, Care Score, report or certificate. Numbers marked (D) are in `config/play.php`.

```mermaid
sequenceDiagram
  autonumber
  participant Tick as Decay tick (every minute)
  participant P as PlayService
  participant DB as PostgreSQL
  participant C as Child app
  participant API as Laravel API
  participant R as Reverb (private-pet.{id})
  Note over P: play only for a challenge in trial or paid (not a mutt shown as free),<br/>not waiting for payment, with a profile (legacy: no — D), born, active
  Tick->>P: ensureInvitationsScheduled (once per family-local day)
  P->>DB: pet_play_events: 1 ball + 1 cuddle invitation, random order,<br/>whole minutes in 07:00–20:00 outside quiet hours, ≥ 3 h apart, open 2 h (D)
  Tick->>P: expireDue (pending past expires_at → expired) · frozen: skipWhileFrozen
  Tick->>P: offeredInvitationId before / after the tick
  alt invitation appears or ends (and no metric change)
    Tick-->>R: PetUpdated play {play.invitation}
  end
  Note over P: invitation shown only while today's walk goal is reached (David Q4),<br/>hunger and thirst > 30 % (D), no mess, not quiet hours, not locked
  C->>API: POST /api/child/pet/play {kind: play | cuddle} (mini-game finished)
  API->>P: lock pet · 423 locks · decay catch-up · canPlayNow? else 422 play_not_available
  alt same child + kind within 10 s (D)
    API-->>C: 200 unchanged (no row, no broadcast)
  else shown invitation of that kind
    P->>DB: invitation → done (completed_by = first child, Q8)
  else
    P->>DB: free row (done)
  end
  P->>DB: pets.happy_until = now + 30 min (Q5)
  P->>DB: activities_log played_with_pet / cuddled_pet (1 row per child + kind per hour, D; else value + 1)
  API-->>C: 200 {play {kind, source}, state.play {can_play, invitation, mood {happy_until, scene: playing}}}
  API-->>R: PetUpdated play (after commit)
  Note over R: parent dashboard: timeline row + play_today {play, cuddle} — no push, no score
```

### 5g. Cat wand play instead of the walk (M5-R06-04, David 2026-10-08)

Cats only (hidden behind `PETPREP_CATS_ENABLED`). The server starts the ~60 s game (v2, `rules: 2`: one ~25 s hunt in stars — GAMES_SPEC §5) and judges the finish; only a **successful** session counts (meter, routine, 2 h gap). Numbers: goal and gap from `breed_stage_params` (`play_sessions_per_day` kitten 3 / cat 2, `play_min_gap_minutes` 120 — David), game mechanics in `config/wand.php`.

```mermaid
sequenceDiagram
  autonumber
  participant C as Child app
  participant API as Laravel API
  participant W as WandPlayService
  participant DB as PostgreSQL
  participant R as Reverb (private-pet.{id})
  Note over W: cat with a profile only (a dog → 422 wand_not_available) · locks (423) first
  C->>API: POST /api/child/pet/wand/start {rules?: 2}
  API->>W: lock pet · decay catch-up (midnight → meter 0) · expire / interrupt stale sessions
  W->>DB: goal today > 0? mess open? quiet hours now or before the game + TTL ends (cat sleeps)?<br/>last SUCCESSFUL finish + 120 min > now (only below today's goal)?<br/>another child's game running? game + TTL past local midnight?
  alt refused
    API-->>C: 422 needs_cleaning / wand_quiet_hours (next = end of quiet) / wand_too_soon (next = gap end) / wand_session_active (next = its TTL) / wand_day_ending (next = midnight)
  else ok
    W->>DB: same child's active game → aborted (no penalty)
    W->>DB: pet_care_sessions (wand_play, active, 60 s, schedule: pounces, catch_at_ms)
    Note over W: rules 3 (or 2 from an older build) — the simple hunt (GAMES_SPEC §5.2, David 2026-11-08):<br/>stalk 3 s, first 👀 cue 4–5 s, window 2 s, +6 s after a catch, +2.5 s after a miss, ≤ 6 cues, 3 catches · schedule.rules_version 3
    API-->>C: 200 {session {id, ends_at, expires_at, catch_at_ms, pounces_ms, min_away_moves, segments<br/>+ simple: rules_version 3, stalk_ms, first_cue_ms, cue_window_ms, after_catch_ms, after_miss_ms, max_cues, catches_needed, catch_clip_ms}, state.wand}
    API-->>R: PetUpdated wand_started
  end
  Note over C: child drags the feather ~60 s; the cat pounces and catches it at the end;<br/>app records each move {t ms, away: moved away from the cat?}
  C->>API: POST /api/child/pet/wand/finish {session_id, moves[{t, away}], releases?[t]}
  API->>W: same child? ends_at − 5 s ≤ now < expires_at? lock began during the game? every t ≤ 60 000?
  W->>W: v1 score(): ≥ 8 away moves (< 300 ms apart count once) · one in each 15 s quarter · away ≥ 50 %<br/>· an away move ≤ 2 s after every pounce · gaps not machine-regular
  W->>W: simple scoreSimple() over simpleTimeline(releases) (finish from the 3rd catch + 3.5 s, else the last window's end):<br/>★ per cue = a let-go in [cue, cue + 2 s] (next cue = let-go + 6 s); none = no fault (next cue = window end + 2.5 s) · counts at 3 catches
  alt took part
    W->>DB: session completed · pets.energy_level = sessions today / goal × 100 (never lowered)
    W->>DB: activities_log played_wand (actor child, value = n-th of the day) = the play routine
    API-->>C: 200 accepted {result {success: true, away_moves, segments_hit}, state}
    API-->>R: PetUpdated played_wand
  else not enough
    W->>DB: session failed (no meter, no gap, no penalty)
    API-->>C: 200 rejected {result {success: false, reason: too_few_moves | not_spread | wrong_technique | missed_pounces | too_uniform | too_few_stars (v2: + stars, dodges, catch, hint)}} — start again at once
    API-->>R: PetUpdated wand_finished (the game ended)
  end
```

The cat's day (no walk, no walk illness):

```mermaid
flowchart TD
  D([Family-local day of a cat]) --> S["Successful wand sessions<br/>(played_wand rows)"]
  S --> G{"≥ play_sessions_per_day?<br/>(kitten 3 · cat 2)"}
  G -- yes --> DONE["play routine done · meter 100 %<br/>child credited with ≥ ⌈goal / n⌉ own sessions (fair share)"]
  G -- no --> EX{"Birth day, hard stop / vet / game over ≥ 50 % of the non-quiet time,<br/>or quiet hours leave room for fewer games than the goal?"}
  EX -- yes --> NONE["not expected"]
  EX -- no --> MISS["missed at midnight → Care Score"]
  MISS --> FACT["midnight close: pets.play_missed_on = that day<br/>(M5-R06-05: 'scratched the sofa' next day)"]
  M([Family-local midnight]) --> RESET["meter (energy) → 0 · no pet_daily_walks row · never walk illness"]
  LOW["meter ≤ 30 % outside quiet hours"] --> PUSH["play_reminder · once a day · not before night end + 2 h<br/>held while a sibling plays / the gap runs · dropped if the cat played (play_done) or a start is refused without an end today (not_actionable)"]
```

### 5h. Cat litter, scratching and grooming (M5-R06-05, David 2026-10-08)

Cats only (hidden behind `PETPREP_CATS_ENABLED`). A litter use is **not** a mess; only an unscooped tray becomes one. Numbers: `litter_uses_per_day` 3 / 2, `litter_scoop_deadline_hours` 4, `litter_full_change_days` 7, `grooming_sessions_per_week` 3 (Maine Coon) / 2 (Ragdoll) / 1 (British Shorthair, Siberian, Norwegian Forest Cat, Bengal) from `breed_stage_params`; overdue 2 h, scratching 2 h and "matted after ≥ ceil(goal / 2) missed" are game rules traced to `cat-data/data.json`; mini-game mechanics in `config/cat_care.php`.

**M5-R13 (David 2026-10-12):** grooming is no longer cats only — a dog with `pets.grooming_enabled` (both apps declared `dog_grooming`) and a breed `grooming_sessions_per_week` row (1–7 per program week; mutt / Border Collie none) takes the same grooming flow below; litter and scratching stay cats only.

```mermaid
flowchart TD
  U([Litter use at a random minute outside quiet hours<br/>kitten 3 · cat 2 a day]) --> D["tick: due_at = 4 h outside quiet hours<br/>2 h while last week's change was missed and not done since"]
  D --> Q{"Scooped before due_at?<br/>POST /pet/litter/scoop · weekly change · cleaning the accident"}
  Q -- yes --> OK["litter_scoop routine done (actor = child)"]
  Q -- no --> F{"Deadline passed in a normal tick?<br/>(not frozen, no outage)"}
  F -- no --> SKIP["escalated_at · no accident · routine missed / excused"]
  F -- yes --> ACC["litter_accident at due_at · hygiene 0 · pet_litter_accident row"]
  ACC --> LADDER["dog ladder: phases · alarm after 1 h · illness after 6 h outside quiet · game over after 24 h"]
  ACC --> CLEAN["POST /pet/clean → hygiene 100 % + tray scooped"]
  W([Program week: weekly birthday → next]) --> CH{"litter_change session completed in the week?"}
  CH -- yes --> CHD["litter_change routine done (on the day the week ends)"]
  CH -- no --> CHM["missed → next week's uses get 2 h until changed"]
```

```mermaid
sequenceDiagram
  autonumber
  participant C as Child app
  participant API as ChildPetController
  participant S as ScratchingService
  participant DB as PostgreSQL
  participant R as Reverb
  Note over S: midnight close: play routine missed → play_missed_on = yesterday<br/>→ one scratching at a random minute outside quiet hours (max 1/day)
  Note over S: tick applies it like chewing: hygiene 0 · pet_scratched · scene "scratching" · 2 h deadline outside quiet
  C->>API: POST /api/child/pet/scratching/start
  API->>S: start (lock, decay catch-up)
  S->>DB: pet_care_sessions (scratching, land_at_ms 800–2000, praise window 3000 ms)
  API-->>C: 200 {session {id, land_at_ms, praise_window_ms, min_reaction_ms}}
  C->>API: POST /api/child/pet/scratching/finish {session_id, praise_ms}
  alt land + 150 ms ≤ praise ≤ land + 3 s
    S->>DB: scratching cleaned · hygiene 100 % (no other mess) · resolved_scratching (actor child)
    API-->>R: PetUpdated resolved_scratching
  else too early / too late / no praise
    API-->>C: 200 rejected — no penalty, try again
    API-->>R: PetUpdated scratching_finished
  end
```

```mermaid
flowchart TD
  G([Brushed cat / dog grooming (M5-R13) — POST /pet/grooming/start + finish]) --> R{"Refused?"}
  R -- "not available (no flag / no breed row) · week done (N) · today done · quiet hours · another child · mess open" --> NO["422 + next_allowed_at"]
  R -- no --> S["30 s comb strokes (60 s while matted)"]
  S --> OKG["groomed_pet → a grooming slot of the week · matted coat cleared"]
  WE([Weekly birthday — tick closeGroomingWeek]) --> M{"≥ ceil(N / 2) of the week's N slots missed?"}
  M -- yes --> MAT["coat_matted_at + pet_coat_matted row<br/>visible only: no illness, no metric / mood effect"]
  M -- no --> FINE["nothing"]
  MAT --> S
```

### 5i. Cat HUD in the app (M5-R06-08b, 2026-10-09)

Hidden until R06-09 (`CAT_UI_READY` false). The dock and chips only open the mini-games; the server judges every game. Broadcasts update the cat blocks at once; texts switch to the cat's while the child app shows a cat.

```mermaid
flowchart TD
  V["ChildPetView (GET /api/child/pet)<br/>pet.species = cat"] --> K{"dockKinds(view)"}
  K -->|dog| DD["Hrani · Voda · (Pelji ven) · Sprehod · Očisti<br/>(unchanged)"]
  K -->|cat| CD["Hrani · Voda · Pesek · Igra · Očisti<br/>no walk / steps / Šola"]
  CD -->|Pesek| O1["openCatGame('scoop')"]
  CD -->|Igra| O2["openCatGame('wand')"]
  CH["Chips (careChips): Počeši (brushed cats; M5-R13 brushed dogs) · Menjava peska · Crkljanje"] -->|tap| O3["openCatGame('grooming' / 'litter_change')<br/>or PlayOverlay 'cuddle'"]
  SC["Scratched-sofa card: Na praskalnik"] --> O4["openCatGame('scratching')"]
  O1 & O2 & O3 & O4 --> OV["CatCareOverlay → start / finish (server judges)"]
  OV --> ST["state from the 200 / 422 → cache"]
  B["PetUpdated (pet level, no viewer)"] --> BC["applyBroadcast → broadcastCatCare<br/>counters · deadlines · blocked_reason · next_allowed_at<br/>own session + own count kept"]
  BC --> V
  R["422 needs_cleaning"] --> M{"cleanFirstKind"}
  M -->|only scratching| T1["Najprej odnesi muco na praskalnik …"]
  M -->|dog, only chewing| T2["Najprej pospravi copat …"]
  M -->|else| T3["Najprej pospravi / počisti …"]
```

### 5j. »Želje« — wish → purchase → item (M6-W01 / W02, 2026-10-27)

Contract `docs/engineering/WISHES_API.md`. Items are looks only (S1). The webhook never assigns a wish credit; the parent app redeems it right after the purchase.

```mermaid
sequenceDiagram
  participant C as Child app
  participant API as Laravel API
  participant P as Parent app
  participant S as App Store / Play
  participant RC as RevenueCat
  C->>API: POST /api/child/wishes {item_key, design?} (M6-W03 designs)
  API->>API: WishService::create (child → pet lock)<br/>3 open / child · 1 open per pet+key · owned · treats ≤ 2 · 7 days after decline
  API-->>C: 201 {wish, open_count}
  API-)P: push wish_created (parents, formal, max 1 / child / 10 min, held over quiet hours)
  P->>API: GET /api/parent/wishes
  alt Ne zdaj
    P->>API: POST /api/parent/wishes/{id}/decline
  else Kupi
    P->>S: purchase petprep_wish_* (consumable)
    S->>RC: transaction
    RC->>API: webhook NON_RENEWING_PURCHASE → wish_credits (family, unassigned)
    P->>API: POST /api/parent/pets/{pet}/items/redeem {product_id, wish_id, design? | designs?}<br/>Idempotency-Key: store tx id
    API->>API: family → pet → credit lock · oldest credit → pet_items · wish bought · other covered wishes cancelled
    API-->>P: 200 assigned | 409 no_credit (retry)
  end
  RC->>API: REFUND / CANCELLATION → credit revoked · its pet_items revoked (treats → 0)
  Note over API,C: David 2026-11-15: redeem queues the treat clip (QueuePetItemMedia after commit)<br/>until it is stored: wishes.treats.ready = false → »Priboljšek« disabled (»se še pripravljajo«)
  C->>API: POST /api/child/pet/treat (max 2 / local day, not asleep, 423 when locked)
  API-->>C: 422 media_not_ready while the clip is not stored (nothing used up) · 200 accepted + media once it is
  Note over API,C: M6-W03: item content ready → PetUpdated item_media_ready + push item_ready<br/>media.items → bed (sleeping), toy (playing), bowls once (feed: eating clip, water: drink_video), treats once; »Na poti …« → »Že ima«
```

**M6-W03 item content on the server** (`Media\ItemMediaService`, table `item_media`, WISHES_API §8). One look + design + stage is made once; every later pet of that look gets it for 0 $. Every fal call goes through FalGateway / AiSpendGuard (purpose `item_media`).

```mermaid
flowchart TD
  R[redeem → QueuePetItemMedia after commit] --> E
  N[new pet picture stored / linked<br/>first image · new life stage] --> E
  SCH[media:item-media every 10 min<br/>catalogue · poll · heal · backfill of owned items] --> E
  E{ensure pet:<br/>owned design + current picture} -->|no AI media| NM[media_ready true · no content]
  E -->|look / own row current| OK[content shown]
  E -->|missing / stale| PIC{design's catalogue picture?}
  PIC -->|being made| WAIT[image waits]
  PIC -->|stored or given up| IMG[key image: Nano Banana Pro Edit<br/>stage picture + catalogue picture]
  WAIT --> IMG
  IMG -->|webhook → StoreItemMedia| CLIP[clip: Kling 3 s, start frame only]
  CLIP -->|webhook → StoreItemMedia| SET[settle pets of the row]
  SET --> EV[PetUpdated item_media_ready + push item_ready<br/>once per pet + item + design]
  IMG -->|bowls only, David 2026-11-20| DRINK[drink_clip: Kling 3 s from the SAME key image<br/>neutral start pose → head into the bowl with water · ≈ $0.34 per look + design + stage]
  DRINK -->|webhook → StoreItemMedia| DEV[media.items.bowls.drink_video<br/>PetUpdated item_media_ready · no push · never media_ready]
  IMG -. fail .-> H{heal}
  CLIP -. fail .-> H
  DRINK -. fail .-> H
  H -->|budget / balance| BW[wait for the budget · not counted]
  H -->|no_media_generated| VAR[next prompt variant]
  H -->|http / invalid / generation| RT[≤ 2 retries per chain, ≥ 30 min]
  H -->|nothing left / timed_out| EX[exhausted → item shown without content<br/>+ one Discord alert per run: item, breed, reason, link]
  EX --> SET
  EX -->|M6-W07: 1 day and 3 days later, an owner waits,<br/>worst case fits 5 $ a day| LR[ItemMediaHealer: fresh chain<br/>failed clip check → new key image first]
  LR --> IMG
  LR -->|clip alone: other bowls clip fine / image approved / not a check failure| CLIP
```

## 6. Data model (core)

Family model (M2-01, ADR-012): `families` own pets and quiet hours; `family_user` puts parents and children in a family; `pet_caretakers` links children to pets (shared pet = several rows). `users.parent_id` and `pets.user_id` are deprecated mirrors.

```mermaid
erDiagram
  FAMILIES ||--|{ FAMILY_USER : "members"
  USERS ||--o| FAMILY_USER : "one family"
  FAMILIES ||--o{ PETS : "owns"
  FAMILIES ||--o{ CHALLENGE_CREDITS : "purchased challenges (M3-11)"
  PURCHASE_EVENTS ||--o| CHALLENGE_CREDITS : "one credit per purchase"
  PETS |o--o| CHALLENGE_CREDITS : "paid by (one unrevoked)"
  FAMILIES |o--o{ PURCHASE_EVENTS : "RevenueCat ledger (null after delete)"
  FAMILIES ||--o| QUIET_HOURS : "one per family"
  PETS ||--o{ PET_SITUATIONS : "real-life questions, one row per child and showing (M6-N02)"
  USERS ||--o{ PET_SITUATIONS : "answered by the child"
  PETS ||--o{ PET_HOLIDAYS : "at most one planned / active (M6-N03)"
  FAMILIES ||--o{ QUIET_HOURS_CHANGES : "change log (2026-11-24)"
  PETS |o--o{ QUIET_HOURS_CHANGES : "own hours changes"
  FAMILIES ||--o{ FAMILY_INVITES : "second parent"
  PETS ||--|{ PET_CARETAKERS : "1..n children"
  USERS ||--o{ PET_CARETAKERS : "child, max 1 active pet"
  PETS ||--o{ PET_DAILY_STEPS : "steps per child per day"
  PETS ||--o{ PARENT_WALK_ENTRIES : "walks a parent logged (M5-T12)"
  USERS ||--o{ PARENT_WALK_ENTRIES : "child / parent (M5-T12)"
  USERS ||--o{ ACTIVITIES_LOG : "actor (child)"
  USERS ||--o{ USERS : "parent_id (deprecated)"
  USERS ||--o{ PETS : "user_id (deprecated, primary caretaker)"
  PETS ||--o{ ACTIVITIES_LOG : logs
  PETS ||--o{ PET_MEDIA : "image + state video slots (M4-03)"
  PET_MEDIA ||--o{ AI_SPEND_LEDGER : "estimated cost per call"
  PET_LOOKS ||--o{ PETS : "shared look of a free pet (M4-10)"
  PET_LOOKS ||--o{ PET_MEDIA : "look rows: one per kind/state/stage (M4-10)"
  PET_MEDIA ||--o{ PET_MEDIA : "look_media_id: pet slot shows a look row"
  PETS ||--o{ PET_HYGIENE_EVENTS : "messes: poop, puppy accident, chewing; cat: litter uses, litter accident, scratching"
  PETS ||--o{ PET_PLAY_EVENTS : "play invitations + finished plays (mood only, M5-R05)"
  PETS ||--o{ PET_DAILY_WALKS : "closed days"
  PETS ||--o{ PET_CONTRACTS : "one per caretaker"
  PETS ||--o{ PET_STATUS_PERIODS : "hard stop / illness / inactive (M2-06)"
  PETS ||--o{ PET_DAILY_ROUTINES : "closed days' routines (M2-06)"
  USERS ||--o{ PET_DAILY_ROUTINES : "actor (child)"
  USERS ||--o{ CHILD_LOGIN_PINS : "one-time PIN for a child (M2-02)"
  USERS ||--o{ USER_SOCIAL_ACCOUNTS : "Google / Apple identity of a parent (M2-10c)"
  FAMILIES ||--o{ CHILD_LOGIN_PINS : "issued in"
  BREED_CONFIGS ||--o{ PETS : "tunables by breed_slug"
  FAMILIES {
    bigint id
    string timezone "family tz = default for pets without their own"
  }
  CHALLENGE_CREDITS {
    bigint family_id
    bigint purchase_event_id "unique"
    string product_id "petprep_challenge_12w"
    string transaction_id "refund match"
    bigint pet_id "null = available"
    timestamp assigned_at
    string assigned_via "parent or webhook"
    timestamp revoked_at "refund"
  }
  PURCHASE_EVENTS {
    string event_id "RevenueCat event.id, unique"
    string type
    string app_user_id "our parent id"
    string environment "SANDBOX or PRODUCTION"
    jsonb payload "without subscriber_attributes"
    string outcome
  }
  USER_SOCIAL_ACCOUNTS {
    bigint user_id "cascade"
    string provider "google or apple"
    string subject "provider sub, unique with provider"
    string email "as reported at link time, nullable"
  }
  CHILD_LOGIN_PINS {
    bigint child_user_id
    bigint pet_id "join target, nullable"
    string pin_hash "HMAC, open ones unique"
    timestamp expires_at "15 min"
    timestamp consumed_at
    timestamp revoked_at
  }
  FAMILY_USER {
    bigint family_id
    bigint user_id "unique"
    string role "parent or child"
  }
  FAMILY_INVITES {
    string code "8 chars, unique"
    timestamp expires_at "24 h"
    timestamp used_at "single use"
  }
  PET_CARETAKERS {
    bigint pet_id
    bigint user_id "child"
    bool pet_is_active "trigger copy, partial unique"
    bool requires_contract
  }
  PET_DAILY_STEPS {
    bigint pet_id
    bigint user_id
    date local_date
    int steps
    timestamp last_sync_at
    string unit "M5-T12: steps or pushes (report wording)"
    int manual_steps "M5-T12: part of steps parents logged"
    int manual_minutes "M5-T12: those minutes"
  }
  ACTIVITIES_LOG {
    bigint pet_id
    bigint actor_user_id "null = system"
    string activity_type
  }
  USERS {
    bigint id
    string name "child: nickname"
    string email "nullable (PIN-only child)"
    string password "nullable (PIN-only child)"
    smallint birth_year "optional, child"
    string role "parent or child"
    bigint parent_id "deprecated"
    string timezone "parent: mirror of family"
    string pairing_pin
    bigint pairing_pet_id "join PIN target"
    boolean adapted_mode "M5-T12: child, parent switch (pushes instead of steps)"
    string media_display "M5-T11: child, video or picture"
    boolean easy_gestures "M5-T17: child, parent switch (hold instead of swipe)"
    boolean game_feedback "Games phase 1: child, parent switch (game sounds + haptics, default true)"
  }
  PARENT_WALK_ENTRIES {
    bigint pet_id
    bigint child_user_id
    bigint parent_user_id "nullable"
    date local_date "family today or yesterday"
    smallint minutes "1-240"
    int steps "minutes x 100"
    string entry_id "unique per child (idempotency)"
  }
  PETS {
    bigint id
    bigint family_id
    bigint user_id "deprecated"
    string breed_type "every BreedType value - list in docs/breeds (generated)"
    string species "dog or cat, follows breed (M5-R06-01)"
    string name "optional label set by a parent, null = none (M5-R08)"
    string timezone "own IANA zone, null = follows family (2026-11-09)"
    timestamp timezone_changed_at "last own-zone change, 24 h limit"
    double hunger_level
    double thirst_level
    double energy_level
    double hygiene_level
    int daily_step_count
    timestamp last_step_reset_at
    timestamp last_step_sync_at
    timestamp last_decay_at
    timestamp frozen_at
    date hygiene_scheduled_through
    timestamp walk_illness_due_at
    timestamp born_at "null = unborn (M1-07b)"
    string media_status
    jsonb pet_dna
    bool is_hard_stopped
    bool is_game_over
  }
  BREED_CONFIGS {
    string breed_slug
    int daily_steps_required
    float hunger_decay_rate
    float thirst_decay_rate
    smallint poops_per_day
    jsonb feed_windows
    smallint water_times_per_day "expected refills for the score (M5-F11)"
    smallint water_min_gap_minutes
    smallint water_refill_below "water at thirst <= this %, default 60 (M5-F11)"
    boolean premium_unlock "only free or paid source (M5-R06-01)"
    string species "dog or cat"
    int sort_order "picker order"
    jsonb search_keywords "picker synonyms"
    string label_key "i18n breed name"
  }
  PET_HYGIENE_EVENTS {
    string kind "poop accident chewing (M5-R02) litter_use litter_accident scratching (M5-R06-05)"
    date local_date
    timestamp scheduled_at
    string status "pending applied skipped"
    timestamp cleaned_at "cleaned or scooped"
    timestamp due_at "litter use: scoop deadline (M5-R06-05)"
    timestamp escalated_at "litter use: deadline handled"
  }
  PET_PLAY_EVENTS {
    string kind "play cuddle (M5-R05)"
    string source "invitation free"
    date local_date
    timestamp scheduled_at "invitations only"
    timestamp expires_at "invitations only"
    string status "pending done expired skipped"
    bigint completed_by FK "child, null on delete"
    timestamp completed_at
  }
  PET_DAILY_WALKS {
    date local_date
    int steps
    int goal
    bool achieved
    bool birth_day
    timestamp illness_due_at
    timestamp illness_started_at
  }
  PET_CONTRACTS {
    bigint pet_id "unique with user_id"
    bigint user_id "the child"
    string signature_format "svg_path or png"
    text signature
    timestamp signed_at "server time"
  }
  PET_MEDIA_JOBS {
    string request_id
    string status
    string pet_state
    text result_url
  }
```

## 7. Delivery pipeline

```mermaid
flowchart LR
  BR[Feature branch] --> PR[Pull request]
  PR --> CI1["Backend tests<br/>Pest on PostgreSQL"]
  PR --> CI2["Mobile checks<br/>tsc + Jest"]
  CI1 & CI2 --> REV["Independent AI review<br/>(qa-reviewer)"]
  PR --> CI3["Deploy script<br/>shellcheck + harness"]
  PR --> CI4["Production image (M4-05b)<br/>hadolint · build app + web · caddy validate · smoke"]
  REV --> M[Merge to main]
  CI3 & CI4 --> M
  M --> CIM["CI on main only<br/>(no deploy, no OTA — D18)"]
  RW["David: Actions → CI & Deploy → Run workflow<br/>main · target production"] --> DEP["Deploy to Hetzner Production<br/>rsync → incoming/ → deploy-production.sh<br/>--expect-domain api.petprep.si"]
  DD["daily-deploy.yml 03:17 (D21 / D24)<br/>main new + push CI green<br/>dispatch with GITHUB_TOKEN"] --> DEP
  DEP --> PROD[(api.petprep.si)]
  DEP --> OJ["job: Mobile OTA (after the production deploy)<br/>gh workflow run mobile-ota.yml<br/>deploy_run_id + sha (D33, every deploy)"]
  OJ --> OTA["Mobile OTA channel production<br/>(mobile/ changed since the release on main;<br/>already released → nothing)"]
  RW -.->|"workflow_run: user-token runs only, may be late<br/>not relied upon · deduped by the release record"| OTA
```

### 7a. deploy-production.sh (M2-01 / PR #24 / M4-05b)

```mermaid
flowchart TD
  A["1 env preflight<br/>(no git / docker before)<br/>server identity from APP_URL: API domain + Caddy sites<br/>--expect-domain mismatch → exit, nothing changed (D18)"] --> DK["1b disk preflight (D31)<br/>prune old petprep-{app,web} images (keep :production, :previous, in use)<br/>+ old petprep-website images (same rule, only &gt; 6 h old)<br/>image prune -f · builder prune (keep 2 GB)<br/>&lt; 5 GB free → full builder prune → still &lt; 5 GB: exit, nothing changed"] --> B["2 record previous release<br/>.deployed-sha + releases/previous"]
  B --> C["3 pull ghcr.io …/petprep-{app,web}@sha256 (CI-built + checked, D28) → :next · logout<br/>pull fails → buildx preflight · build from the NEW tree (incoming/ or git archive)"]
  C --> D["smoke: run --rm app php artisan optimize<br/>(new image, production env)"]
  D --> ST["storage: chown -R 1000:1000 as root (new image)<br/>verify writable as uid 1000"]
  C -- fails --> X0["exit ≠ 0 · nothing changed<br/>old release keeps serving"]
  D -- fails --> X0
  ST -- fails --> X0
  ST --> PM{"3b migrate:status --pending=3<br/>(new image, live DB) — D19"}
  PM -- "3 pending / error" --> E["4 artisan down (old code, exec --user 1000)"] --> F["5 pg_dump backup"]
  PM -- "0 none: no maintenance" --> F
  F --> G["6 code switch repo/<br/>promote :production→:previous, :next→:production"]
  G --> H{"Caddyfile changed?"}
  H -- yes --> HV["caddy validate (new image)"]
  H -- no --> I
  HV --> I["7 postgres/redis · migrate --force"]
  I --> J["8 up -d app reverb queue queue-broadcasts scheduler caddy<br/>(entrypoint: per-container caches)<br/>no maintenance: queue + queue-broadcasts + scheduler first (D19)<br/>reverb / caddy not restarted (--no-deps) when releases/{reverb,caddy}.fingerprint matches<br/>caddy lb_try_duration 10s holds requests during the app swap<br/>+ force-recreate caddy if Caddyfile changed"]
  J --> K["re-chown storage (warn-only) · wait: php-fpm-ping"] --> L["queue:restart"] --> M2["9 artisan up (3×; one idempotent up without maintenance)"] --> N["health /up through Caddy (5×)<br/>--resolve API domain:443 → IP site fallback (production only)"]
  N --> O["prune old release images BY ID (keep :production + :previous + :next + in use, D31; docker image rm, never -f)<br/>+ petprep-website images (same keep rule, only older than 6 h)<br/>image prune (dangling) · builder prune (keep 2 GB)"]
  G & HV & I -- "fails (pre-migration)" --> R1["revert code + images (:previous→:production)<br/>restart workers · artisan up"]
  J & K & N -- "fails (post-migration)" --> R2["keep new release (schema is new)<br/>up -d · restart workers · artisan up · loud error"]
```

## 8. Real-time delivery (M1-08 private channel, M1-09 queue)

```mermaid
sequenceDiagram
  autonumber
  participant App as Child / parent app<br/>(pusher-js + Echo)
  participant Caddy as Caddy (TLS)
  participant API as Laravel API
  participant Rev as Reverb
  participant Svc as Service<br/>(tick · child action · escalation · hard stop)
  participant Redis as Redis queue "broadcasts"
  participant W as queue-broadcasts worker

  App->>Caddy: wss connect /app/{key}
  Caddy->>Rev: upgrade
  Rev-->>App: socket_id
  App->>API: POST /api/broadcasting/auth<br/>Bearer token · socket_id · channel_name=private-pet.{id}
  API->>API: auth:sanctum → PetPolicy::listen<br/>(owner child or that child's parent)
  alt allowed
    API-->>App: 200 {auth: "key:hmac"}
    App->>Rev: subscribe private-pet.{id} + auth
  else other child / other parent / guest
    API-->>App: 403 / 401 (app falls back to polling)
  end

  Svc->>Svc: DB transaction + row lock, write<br/>(also a parent renaming the pet → event_type pet_renamed, M5-R08)
  Svc->>Svc: PetUpdated::afterCommit(pet, event_type)
  Note over Svc: commit → snapshot payload (no PII)<br/>rollback → nothing sent
  Svc->>Redis: push BroadcastEvent (failure logged, tick continues)
  W->>Redis: pop
  W->>Rev: trigger pet.updated on private-pet.{id}<br/>(Reverb down → retry ×3, then failed job)
  Rev-->>App: .pet.updated {pet_id, metrics, flags, event_type, emitted_at}
```

## 9. Routines, Care Score and traffic light (M2-05 / M2-06)

Routines are derived from data the game already writes; finished days are frozen in `pet_daily_routines`, today is computed live with the same code (PRODUCT_SPEC §9 / §11, ARCHITECTURE §4).

```mermaid
flowchart LR
  subgraph Sources["Existing data (no new client calls)"]
    A["activities_log<br/>fed / watered / cleaned / walked<br/>+ actor_user_id"]
    H["pet_hygiene_events<br/>applied, cleaned_at, kind<br/>(poop · accident · chewing)"]
    W["pet_daily_walks / pet_daily_steps<br/>steps per day (per child)"]
    S["pet_status_periods<br/>hard stop · illness · inactive"]
    C["breed_configs + quiet_hours<br/>feed windows, water ×/day,<br/>family tz"]
  end

  subgraph Ledger["RoutineLedgerService (family-local day, DST-safe)"]
    R["feed = each window · water = N/day pro rata<br/>clean = each mess, 2 h outside quiet hours<br/>walk = daily goal (not on birth day)"]
    X{"done?"}
    E{"overlaps hard stop /<br/>vet / game over?"}
    P{"deadline ahead?"}
  end

  A & H & W & S & C --> R --> X
  X -- yes --> DONE["done (actor)"]
  X -- no --> E
  E -- yes --> EXC["not expected"]
  E -- no --> P
  P -- yes --> PEND["pending (not scored yet)"]
  P -- no --> MISS["missed"]

  DONE & MISS --> T["tick: closeDueDays()<br/>final days → pet_daily_routines<br/>(insert-or-ignore, pointer)"]
  DONE & MISS & PEND --> L["live: today"]

  T & L --> CS["CareScoreService"]
  CS --> PS["Pet: done / expected × 100 − 10 × illnesses"]
  CS --> KS["Child (fair share): min(100, own done / Σ 1/n × 100)<br/>− 10 × illnesses since start"]
  CS --> TL["Traffic light today:<br/>red = game over · phase 3 now (0 % > 1 h outside quiet hours) · ill today<br/>yellow = > 2 missed · else green"]
  PS & KS & TL --> API["GET /api/parent/dashboard (family.children[] / pets[])<br/>GET /api/parent/children/{id}/report (7, 30 or 84 days)"]
```

```mermaid
sequenceDiagram
  autonumber
  participant Tick as pets:process-decay (every minute)
  participant Dec as PetDecayService
  participant Esc as EscalationService
  participant Led as RoutineLedgerService
  participant DB as PostgreSQL

  Tick->>Dec: decay + hygiene events + midnight close (walk row)
  Tick->>Esc: phases, illness, game over<br/>(Pet hooks write pet_status_periods)
  Tick->>Led: closeDueDays()
  Led->>DB: pets WHERE routines_next_close_at ≤ now (or never closed)
  loop each due pet
    Led->>DB: batch-load activities, events, walks, steps, periods, quiet hours
    Led->>Led: compute days after routines_closed_through … yesterday
    alt a day still has a pending routine (e.g. 21:30 mess due 07:30)
      Led->>DB: rows of the final days + pointer, next = that deadline
    else all final
      Led->>DB: rows (insert-or-ignore) + pointer, next = next local midnight
    end
  end
```

**Per-pet isolation of the tick (David 2026-11-04, after PR #737).** One throwing pet never stops the loop for the others, and a failing stage never skips the next one.

```mermaid
flowchart LR
  T["pets:process-decay<br/>guard.begin()"] --> ST["each stage: payment locks → holidays → decay → escalation<br/>→ routines → certificates → birthdays<br/>(a stage that throws as a whole: report, next stage still runs)"]
  ST --> L{"per pet: own transaction + row lock<br/>(savepoint inside a caller's)"}
  L -- ok --> N[next pet]
  L -- throws --> RB["roll back this pet only<br/>PetLoopGuard::failed(stage, pet id, e)<br/>→ report() → System health"]
  RB --> N
  N --> F["guard.finish(): one log line per run (counts)<br/>+ one queued Discord game_loop_pet_error<br/>for pets not alerted today (Ljubljana day)"]
  F --> H[heartbeat]
```

**Holiday with a pet-sitter (M6-N03, PRODUCT_SPEC §14.3).** A holiday is a hard stop that starts and ends by itself at the pet-local midnight.

```mermaid
stateDiagram-v2
  [*] --> planned: parent announces it
  planned --> planned: child picks a sitter + packs the bag
  planned --> cancelled: parent cancels / game over / server slept over it
  planned --> active: tick on starts_on → hard stop ON<br/>(paused_pet = it was not stopped before)
  active --> active: parent stops the pet himself → paused_pet = false
  active --> finished: tick after ends_on, or the parent ends it / resumes the pet
  finished --> [*]: paused_pet → close the day without illness, hard stop OFF<br/>otherwise the pet stays stopped
```

**Game-loop stall guard (DEPLOYMENT.md D34, incident 2026-11-04).** A killed run can block its event only until its overlap lock expires; a stall is reported by a separate event.

```mermaid
flowchart LR
  BOOT["scheduler container start<br/>(reboot, deploy, restart)"] --> CC["entrypoint: schedule:clear-cache<br/>(stale mutexes of killed runs)"] --> SW[schedule:work]
  SW --> D["pets:process-decay<br/>withoutOverlapping(3)"] --> HB[(heartbeat<br/>Redis cache)]
  SW --> C["system-health:game-loop-check<br/>every minute, own lock (2 min), background"]
  HB --> C
  C -- "heartbeat > 5 min old,<br/>previous check ran (no gap)" --> CL{"Cache::add claim<br/>per stall episode<br/>(= last heartbeat)"}
  CL -- new --> DC["Discord game_loop_stalled<br/>(minutes only, sent directly)"]
  CL -- taken --> X[nothing]
  DC -- "post failed" --> R[claim released → next minute retries]
  HB --> SH["/admin/system-health tile red<br/>+ recovery hint"]
```

## 9a. Parent app on real data (M2-05 mobile)

The parent app reads only server results (no scoring on the phone). Live events patch the cached dashboard; anything other than a decay tick refetches the computed parts; without a subscribed channel the dashboard polls every 30 s.

```mermaid
sequenceDiagram
  autonumber
  participant UI as ParentDashboardScreen (light)
  participant Q as TanStack cache
  participant API as Laravel API
  participant Rev as Reverb (private-pet.{id})

  UI->>Q: useParentDashboard (['parent','dashboard'])
  Q->>API: GET /api/parent/dashboard
  API-->>Q: family.children[] {traffic_light, care_score, today, last_7_days, progress}<br/>family.pets[] {metrics, flags, timeline}
  Q-->>UI: one ChildOverviewCard per child
  UI->>Rev: ParentLiveChannels: ONE connection, a private channel per active pet (status per pet)
  alt every pet channel subscribed (wsStatus = connected)
    Rev-->>Q: .pet.updated metric_changed → patch metrics / flags (refetch ≤ 1× per 60 s)
    Rev-->>Q: .pet.updated fed_pet, hard_stop_*, illness_triggered … → patch + invalidate dashboard, activities, reports
    Q->>API: GET /api/parent/dashboard (refetch)
    loop every 3 min while live (deadlines pass without events)
      Q->>API: GET /api/parent/dashboard
    end
  else any pet channel down / reconnecting
    loop every 30 s (paused in background)
      Q->>API: GET /api/parent/dashboard
    end
  end
  UI->>API: "Podrobnosti" → GET /api/parent/children/{id}/report?days=7|30|84
  UI->>API: timeline → GET /api/parent/activities?pet_id=&page=1,2,… ("Naloži več")
  UI->>UI: Nadzor → hard stop: in-app confirmation
  UI->>API: POST /api/parent/hard-stop {pet_id, active: confirmed intent} (idempotent set)
  API-->>Q: {pet_id, is_hard_stopped} → cache, then refetch
  UI->>API: POST /api/parent/invite-parent → code → system share sheet
  UI->>API: POST /api/parent/join-family {code} (only while own family is empty)
```

## 10. AI media pipeline — profiles, spend caps, DNA v2, AI Lab (M4-02 / M4-07 / M4-08)

```mermaid
flowchart TD
  subgraph Birth["Pairing (one DB transaction, family row locked)"]
    P[PairingService::createPet] --> D{"AI_PET_DNA_VERSION<br/>(a cat: always 2, M5-R06-07)"}
    D -- "2 or cat" --> V2["PetDnaService::forNewPet<br/>seed = crc32(pet id + salt)<br/>traits from config/breed_appearance.php<br/>unique trait combo per family + breed"]
    D -- "1 (dogs only)" --> V1[FalAiService::generateInitialPetDna<br/>refuses a cat]
    V2 --> PR["prompt = breed + traits + photo style<br/>species template: dog or cat (no 'dog' in a cat prompt)<br/>(no names, no personal data)"]
    PR --> J[[GeneratePetReferenceImage<br/>dispatched after commit]]
    V1 --> J
  end

  subgraph Lab["Filament /admin/ai-lab (superadmin)"]
    L1["Image run: breed (dogs + cats), fixed traits,<br/>optional life stage (M5-R06-07),<br/>1-4 samples x image profiles"] --> LE{"estimate within AI_LAB_MAX_RUN_USD<br/>and remaining budget?"}
    L2["Video run: lab image x video profiles x state<br/>(state must exist for the species)"] --> LE
    L3["Per-pet cost per species<br/>(production profiles, no fal call)"]
    LE -- no --> LR[notification: not started]
    LE -- yes --> LJ[["RunMediaLabImage / SubmitMediaLabVideo<br/>one job per call"]]
  end

  J --> G
  LJ --> G
  G["FalGateway (only fal HTTP client)<br/>LogicException inside a DB transaction<br/>profile from config/media.php"] --> R{"AiSpendGuard::reserve<br/>advisory lock, own short transaction<br/>pets budget (/admin → AI budget, else env) or separate lab budget (/admin → AI budget → AI Lab, else env)<br/>today + month (reserved + committed)"}
  R -- over cap --> X1["AiCallException budget_daily / budget_monthly<br/>no HTTP; pet: media_status failed + media_error"]
  R -- "ok: ledger row reserved" --> H["HTTP outside any transaction<br/>sync: fal.run/endpoint (images)<br/>queue: queue.fal.run/endpoint + fal_webhook (videos)"]
  H -- 2xx --> C[ledger committed]
  H -- "402 / 403 exhausted balance" --> B["ledger void, fal_balance<br/>Log::critical once per hour<br/>Filament flag 24 h"]
  H -- "4xx/5xx answer or not sent (DNS / connect / TLS)" --> E["ledger void, http_error<br/>reference image: queue retry"]
  H -- "timeout / reset after sending" --> T["ledger committed + http_error (cost kept)<br/>lab video: status unknown"]
  X1 -.-> RT["daily media:retry<br/>(budget / balance: images, then videos) + Filament Retry image<br/>+ /admin → AI budget → Retry blocked media now"]
  S2 -.-> SW["hourly media:sweep-lab: running > 1 h → timed_out"]
  C --> S1["image url (*.fal.media) → pet_media image slot → StorePetMedia / lab result"]
  C --> S2["request_id → pet_media / media_lab_results"]
  S2 -.-> W["POST /api/webhooks/fal-ai (ED25519, fail closed)<br/>pet_media → StorePetMedia (§10a)<br/>else media_lab_results → lab gallery"]
  S2 -.-> PL["AI Lab 'Check pending' → PollMediaLabResult<br/>(free status read, queue.fal.run only)"]
  C --> WG["Filament AiSpendOverview: today / month vs caps, fal balance"]
  C -.-> BW[["M5-T15: ai:budget-check every 5 min → CheckAiBudgetAlerts (queued)<br/>AiBudgetMonitor: production + lab, day + month<br/>≥ 80 % warning · 100 % blocked (percent of the cap)"]]
  BW --> BD{"ai_budget_alerts row new?<br/>(budget, period, key, threshold)"}
  BD -- yes --> BN["AiBudgetAlertNotification → superadmins<br/>Filament bell (+ mail if MAIL_MAILER is real)"]
  BN -- "bell written + DISCORD_ALERTS_WEBHOOK_URL set" --> DC["M5-T19: DiscordWebhook::send(toAdminAlert())<br/>one POST, embed yellow / red, link /admin/…<br/>429 → wait retry_after (≤ 10 s, 2×) · failure → report(), claim kept"]
  BD -- "no (already sent)" --> BX[nothing]
  BW --> FB["FalGateway::accountBalance()<br/>GET api.fal.ai/v1/account/billing?expand=credits (≤ every 15 min)<br/>low &lt; admin threshold (20 $) / exhausted → once a day"]
  BW -.-> BB["AiBudgetBanner: dashboard + System health<br/>green / yellow / red, link /admin/ai-budget"]
```

## 10a. Pet media at birth + own storage (M4-03 / M4-05, 2026-10-05)

```mermaid
sequenceDiagram
  autonumber
  participant Pair as Pairing (transaction)
  participant Q as Queue worker
  participant FAL as fal.ai
  participant API as Laravel API
  participant DB as PostgreSQL
  participant Disk as pet-media disk (app_storage)
  participant App as Child / parent app
  Pair->>Q: GeneratePetReferenceImage (after commit)
  Q->>DB: claim image slot pending → running
  Q->>FAL: fal.run nano-banana-pro (DNA v2 prompt, seed) — budget reserve first
  FAL-->>Q: images[0].url (*.fal.media, allowlisted)
  Q->>DB: slot.source_url, ledger committed ($0.15)
  Q->>FAL: StorePetMedia: GET url (≤ 25 MB, finfo jpeg/png/webp, ≤ 3 allowlisted redirects)
  Q->>Disk: {pet}/reference-g1.jpg
  Q->>DB: slot ready, pets.media_status = ready
  Q-->>App: PetUpdated reference_image_ready (media.reference_image_url signed)
  Note over Pair,Q: videos only once the pet is born:<br/>first contract → signContract → PetPreparationService::begin (M5-T06:<br/>something missing? preparation_started_at = now → app shows »Pripravljamo …«)<br/>→ queueStateVideos (after commit) (image stored first? then StorePetMedia queues them)
  Q->>DB: queueStateVideos: slots per MediaEntitlementService<br/>(basic: idle + sleeping · challenge paid by a purchase, M3-11 P6: all 6<br/>+ behaviour per species — dog accident / chewing, cat scratching, M5-R06-07)<br/>queued in preparation order (M5-T06): idle, sleeping, hungry, playing, rest
  loop each entitled state (in that order)
    Q->>DB: SubmitPetStateVideo: claim slot
    Q->>FAL: queue.fal.run kling-video/v3/pro/image-to-video<br/>start_image_url = our signed URL (6 h), 5 s, no audio, fal_webhook
    FAL->>API: GET /api/media/{image}?signature (start frame)
    FAL-->>Q: request_id → slot (ledger $0.56)
    FAL->>API: POST /api/webhooks/fal-ai (ED25519)
    API->>DB: lock slot by request_id, source_url (idempotent)
    API->>Q: StorePetMedia (after commit)
    Q->>FAL: GET video (≤ 60 MB, video/mp4)
    Q->>Disk: {pet}/{state}-g1.mp4
    Q->>DB: slot ready
    Q-->>App: PetUpdated video_ready (media.videos, current_video_url, preparation)
    opt last entitled item of a running preparation (M5-T06, once per pet)
      Q->>DB: pets.preparation_ready_at = now (row lock, written once)
      Q-->>App: if announce (10 s ≤ duration ≤ 2 h): PetUpdated pet_ready + push pet_ready<br/>to caretaker children + parents (title = pet name, data {type, pet_id}) → »Vse je pripravljeno: Luna«
    end
  end
  App->>API: GET /api/media/{id}?expires&v&signature (Range) — via Caddy → PHP-FPM
  API-->>App: 403 expired / tampered / other family token · 404 no stored file
  Note over API,Disk: production (PET_MEDIA_SERVE_VIA=caddy, M4-05b): PHP answers 200 + empty body +<br/>X-Accel-Redirect: /{pet}/{file} (path checked against a strict pattern);<br/>Caddy handle_response serves the file from /srv/storage/app/pet-media (read-only):<br/>200 / 206 / 304, Content-Type + Cache-Control private copied, nosniff — the header never reaches the app.<br/>Local dev / tests (php): BinaryFileResponse straight from PHP.
```

### 10a-1. Pet media on object storage (M4-05, built 2026-10-24, off until David sets `PET_MEDIA_DISK=s3`)

```mermaid
sequenceDiagram
  autonumber
  participant App as App (expo-video / expo-image / mediaFileCache)
  participant API as Laravel API (PetMediaController)
  participant S3 as Hetzner Object Storage<br/>private bucket (pet-media/…)
  participant Q as Queue worker
  participant Mirror as mirror bucket (other location)
  Q->>S3: StorePetMedia: putFileAs {pet}/{state}-gN.mp4 (faststart first)
  App->>API: GET /api/media/{id}?expires&v&signature (cache key = path + v)
  API->>API: signature + optional token → PetPolicy::listen (unchanged)
  API-->>App: 403 (also < 5 s left) / 404 (no stored file) — or 302 Location: presigned bucket URL<br/>(≤ 300 s, ≤ expires, HEAD → HeadObject, no-store, no-referrer)
  App->>S3: GET presigned URL (Range 206 for AVPlayer)
  S3-->>App: bytes (Content-Type / inline / private max-age from the presign)
  Note over API,S3: fal fetches start frames through the same redirect.<br/>media:move-to-object-storage copies the local files first (same keys, --verify MD5, never deletes);<br/>--prune-local only after the switch; --to-local copies back for a rollback.
  Q->>Mirror: nightly backup-offsite.sh: rclone sync → current/, deleted/<date>/ kept 35 days<br/>(empty bucket → no sync; ≤ 10 % deletions; mirror bucket in a separate Hetzner project)
```

```mermaid
flowchart LR
  F{"failure"} --> B["budget / fal balance / disabled"] --> BF["slot failed + reason<br/>pet playable without media"] --> RT["daily media:retry (00:23 UTC)<br/>or /admin → AI budget → Retry blocked media now<br/>within budget: images, then videos"]
  F --> N["fal 5xx / network before acceptance"] --> QR["queue retry 30 s · 2 min · 10 min"] --> GF["failed http_error"]
  F --> T["submit timed out after sending"] --> TK["failed http_error, cost kept"]
  F --> E["webhook ERROR / non-fal URL"] --> EF["failed generation_failed / invalid_response"]
  F --> D["download 4xx / too big / wrong type"] --> DF["failed invalid_response<br/>(image: fal URL forgotten)"]
  F --> L["lost webhook / job / worker"] --> SW["hourly media:sweep:<br/>queued key / pose images: poll fal (free) ≥ 10 min after submit (2026-10-28)<br/>2 h → timed_out · re-queue download · reclaim after 10 min"]
  GF & TK & EF & DF & SW -.-> AD["media:backfill / Filament Generate missing / Regenerate"]
  GF & EF -.->|"school / game pose · phase clip or the reference image of a pet with phase clips"| AR["hourly media:retry-activity-clips (:17, David 2026-10-28):<br/>≥ 30 min after the failure, ≤ 2 auto retries per failure chain<br/>(look row counts for a shared look), within today's budget"]
  SW -.->|"timed_out: never resubmitted (may still finish at fal)"| AL
  AR -->|"no_media_generated on a pose (2026-11-02)"| PV["next prompt variant (pet_media.prompt_variant)<br/>never the identical request"] --> AR
  AR -->|"out of retries · refused, no variant left · quality_failed · disabled · flagged"| AL["recovery exhausted, one report per chain:<br/>activity → SIMPLE mode (pets.simple_activities, no phase group, classic stage)<br/>+ Discord activity_media_stuck (counts only) + AI media panel"] -.->|"optional, never needed"| AD
  AL -.->|"every phase clip shown again (any path)"| FM["full mode returns by itself"]
  OLD["reports before 2026-11-02 (recovery_version 0)"] -->|"hourly run, once"| AL2["simple mode now + one more try (look row once)"] --> AR
  UP["M5-T16 /admin → Upgrade to new media / media:backfill --state-media:<br/>preview (no spend, per look) → confirm (frozen set, recomputed) →<br/>UpgradePetsToStateMedia chunks → generateMissing(upgrade)"] -.-> RT
```

**School derived clips (school smooth playback, David 2026-10-28 — ffmpeg on our host, 0 $, never fal):**

```mermaid
flowchart LR
  ST["school phase clip stored / replaced / approved<br/>(look row or unique pet row)"] --> J[GenerateSchoolClipDerivative<br/>queue default, unique per source]
  BF["media:school-derivatives every 10 min<br/>≤ 12 due sources: missing / stale / &lt; 3 failures"] --> J
  J --> CP[temp copy from pet_media / pet_media_s3] --> FF["ffmpeg: attention / success → ping-pong loop<br/>performing → reversed release ≤ 2.5 s<br/>H.264 CRF 23, ≤ 1280 px, faststart"]
  FF --> W[write next to the source through the disk<br/>pet_media_derivatives row: source_path = source storage_path]
  W --> P["payload media.phases + phase_seconds:<br/>school_cmd_attention_loop · _success_loop · _release<br/>GET /api/media/{slot}/derived/{key}"]
  W --> TS["TrainingService schedule: P = performing length, R = release length<br/>(rules v2, GAMES_SPEC Š2: R = mask 1.2 s — the release clip is kept but not played)"]
```

**Ball derivatives (GAMES_SPEC phase 1) and the wand crouch loop (phase 2), David 2026-10-30 — same job / backfill / heavy lock, 0 $:**

```mermaid
flowchart LR
  BS["ball_waiting / ball_running / wand_stalking stored<br/>(look row or unique pet row)"] --> J2[GenerateSchoolClipDerivative<br/>or media:school-derivatives]
  J2 --> WL["ball_waiting → ping-pong at FULL size, CRF 21<br/>= ball_waiting_loop (file)"]
  J2 --> CL["wand_stalking → last 1 s only (trim) → ping-pong at FULL size, CRF 21<br/>= wand_crouch_loop (file, games phase 2) → media.phases.wand_crouch_loop"]
  J2 --> EX["ball_running → 64×64 grey frames (one ffmpeg call)<br/>exitSideFrom(): last frame = empty room,<br/>latest frame with the dog (middle → end) → centre x"]
  EX --> ES{"x ≤ 0.38 left · x ≥ 0.62 right<br/>else / no dog / contrary move → center"}
  ES --> MR["pet_media_derivatives row, no file:<br/>key ball_running_exit_side, exit_side"]
  AD["AI media panel »Set ball exit« (superadmin)"] -->|"override (kept for this file) / measure again"| MR
  WL --> PL["media.phases.ball_waiting_loop + phase_seconds"]
  MR --> PM["media.phase_meta.ball_running.exit_side"]
  PL & PM -.->|"missing = app fallback (loop ball_waiting, ball to the centre);<br/>GameMediaReadiness unchanged — never a lock"| APP[child app ball game]
```

**Frugal clips (David 2026-10-30, switch `frugal_clips`, default off) — same derived-clip job, sources mapped, payload keys unchanged. The reversed `sleeping_to_idle` (B) was dropped the same day (David: »looks like rewinding a tape«) — it is made by fal again; legacy reversed slots are repaired by `media:frugal-unreverse`:**

```mermaid
flowchart LR
  SW{{"frugal_clips on?<br/>(fresh at every fal entry point)"}} -->|off| GEN["generate the full set as before<br/>(4 attention · both transitions · 5 s loops)"]
  SW -->|on, dogs only| MARK["queueStateVideos: attention target without a CURRENT clip<br/>(shared look: no look row at the pet's stage) →<br/>pet slot + look row .frugal_source = sit attention<br/>never submitted; a slot waiting for a look row → pending"]
  SW -->|on| SHORT["sleeping / low_energy / sick loops<br/>Kling duration 3 (state_short)"]
  SW -->|on or off| BOTH["both transitions made by fal<br/>(sleeping_to_idle never reversed since 2026-10-30)"]
  MARK --> MAP["MediaEntitlementService source mapping<br/>come / place / potty attention → sit attention"]
  SHORT --> J[GenerateSchoolClipDerivative]
  J --> FF["nice + prlimit, one heavy job at a time<br/>ffmpeg, full size (1076 × 1924), CRF 21<br/>ping-pong (~5.9 s)"]
  FF -->|fails 3× on the same file| FB["fallBackFromDerivative: made by fal the normal way<br/>(5 s loop) + admin alert"]
  MAP --> P["payload, same keys:<br/>phases.school_cmd_attention(_loop) = sit's<br/>videos.state = ping-pong"]
  FF --> P
  MAP --> R["readiness / preparation:<br/>a target counts when its SOURCE is shown"]
  PV["media:frugal-preview --look / --pet<br/>stored dog loops only, 0 $"] --> SU["previews/frugal/… + signed superadmin capability URLs<br/>deleted after 24 h (--prune, daily)"]
```

**Legacy reversal repair — the normal pipeline replaces a legacy slot whenever it runs for that pet (queueStateVideos, Generate missing, stage remake, ResumeStateMedia, media:retry); `media:frugal-unreverse` (never scheduled) sweeps the rest:**

```mermaid
flowchart TD
  L["legacy slot: sleeping_to_idle.frugal_source = idle_to_sleeping<br/>no own clip → payload / preparation serve the reversed derivative"] --> DRY["--dry-run (0 $): one item per own-media pet<br/>+ one per shared look + stage (generated once)<br/>action generate / link / wait · est. 0,56 $ per new clip"]
  DRY --> RUN["real run: lock · release leftovers · fal on? ·<br/>AiSpendGuard pre-check of the total (--limit; each submit guarded again → may end partly queued) · recent items = wait · audit media_frugal_unreverse"]
  RUN --> Q["SubmitPetStateVideo per pet slot<br/>(failed / stale → resetForNewGeneration; pool pet → its look row, once)"]
  Q --> PIPE["fal → candidate → quality check → compress-on-store"]
  PIPE --> ST["markStored / linkToLook: own clip shown, marker cleared"]
  Q -. "until then (also after a failed / refused submit)" .-> L
  ST --> REL["releaseLegacyReversal → FrugalUnreverseService::releaseFor:<br/>no pet (active or not) still marked → delete derivative row,<br/>clear the look row's leftover marker,<br/>then its file if unreferenced (isReferenced)"]
```

## 10b. App playback of pet media (M4-03 app side, 2026-10-05)

```mermaid
flowchart TD
  P["media from GET /api/child/pet · pet.updated · dashboard"] --> N["normalizePetMedia"]
  N --> W{"videoStateFor(pet_state, lock)"}
  W -- "game_over / inactive / contract" --> IMG
  W -- "ill → sick · hard stop → sleeping · else pet_state" --> V1{"videos[state]?"}
  V1 -- yes --> PLAY["video layer (key = path + v)"]
  V1 -- no --> V2{"videos.idle?"} -- yes --> PLAY
  V2 -- no --> V3{"no videos map and current_video_url?"} -- yes --> PLAY
  V3 -- no --> IMG{"reference image?"} -- yes --> I["image (useStableUrl)"]
  IMG -- no --> PH["placeholder (HUD avatar / paw + breed)"]
  PLAY --> R{"first frame?"} -- yes --> X["300 ms crossfade, old player released"]
  PLAY --> E{"player error"} -- first --> RF["keep last frame + refetch state once → re-signed URL → retry"]
  E -- second --> CD["failed 60 s (image / idle) → one more try"] -- fails --> I
  W -. "vet / hard stop" .-> GREY["video keeps playing under the translucent grey lock"]
```

```mermaid
sequenceDiagram
  participant S as Server (poll / broadcast)
  participant V as PetMediaView
  participant A as layer A (idle, playing)
  participant B as layer B (hungry)
  S->>V: same idle file, new signature
  Note over V,A: mediaKey unchanged → nothing happens (no restart)
  S->>V: pet_state hungry
  V->>B: mount hidden, useVideoPlayer(url)
  B-->>V: onFirstFrameRender (or readyToPlay + 1 s)
  V->>B: fade in 300 ms
  V->>A: unmount → player released
  S->>V: pet_state idle again during B's 300 ms fade-in
  V->>B: stop fade-in, fade out (leaving) → released
  V->>A: (still mounted) back to opacity 1
  Note over V: AppState background / opaque lock (game over, inactive) / walk → pause · foreground → play
```

## 10c. "Moj kuža" album: HUD → album → viewer (2026-10-05, PR #31)

```mermaid
flowchart TD
  M["pet.media (child state / parent dashboard)"] --> B["buildAlbumItems"]
  B --> E{"anything stored, or status pending / partial?"}
  E -- "no (disabled / failed)" --> NB["no album button · empty album"]
  E -- yes --> T["photo + one tile per entitled state (media.states)"]
  T --> T1["stored → playable tile"]
  T --> T2["entitled, not stored → grey 'Še ni posnetka'"]
  T --> T3["not entitled → hidden"]
  HUD["Child HUD settings sheet: Album row"] -->|"isAlbumVisible"| G["PetAlbum grid (no players)"]
  PD["Parent child detail: 'Vsi posnetki kužka' (read-only)"] --> G
  HUD -. "HUD video paused · HUD hidden from a11y" .-> G
  G -->|"tap playable tile"| VW["viewer: photo or ONE looping video (muted + sound toggle, cache)"]
  VW -->|"arrows / swipe (wrap)"| VW
  VW -->|"back / Android back"| G
  G -->|"X / Android back"| C["close → HUD video resumes"]
  L["lock starts / HUD unmounts"] -->|"isAlbumVisible = false (no reopen on unlock)"| C
  VW --> ER{"load error"}
  ER -->|"useStableUrl: newer URL of same file"| VW
  ER -->|"else"| UN["'Posnetka trenutno ni mogoče predvajati.' + 'Poskusi znova'"]
  UN -->|"refetch once per media, again after 5 min"| RF["onMediaExpired → refetch state"]
  X["1 min before media.expiresAt (album open)"] --> RF
  RF -->|"re-signed URLs"| VW
```

## 10d. Shared look pool for free pets (M4-10, David 2026-10-09)

A new profiled pet of a free breed (mutt, domestic cat) gets one of 20 looks per breed; a look's media are generated once and every later pet of the look links the stored files (0 $). Paid breeds, legacy-profile pets and DNA v1 keep a unique DNA.

```mermaid
flowchart TD
  P[PairingService::createPet<br/>family row locked] --> A{free breed + profile<br/>+ pool enabled?}
  A -- no --> U[PetDnaService::forNewPet<br/>unique DNA v2]
  A -- yes --> C{breed has &lt; 20 looks?}
  C -- yes --> N[create next look<br/>insert-or-ignore pool_index<br/>traits not in pool / family]
  N -- lost the race --> C
  C -- no --> F{looks the family<br/>does not show?}
  F -- yes --> R1[random unused look]
  F -- no --> R2[random look]
  N --> D[pets.pet_look_id + pet_dna = look DNA]
  R1 --> D
  R2 --> D
```

```mermaid
sequenceDiagram
  autonumber
  participant J as Job (GeneratePetReferenceImage /<br/>SubmitPetStateVideo of pet X)
  participant S as PetMediaService
  participant L as pet_media look row<br/>(look, kind, state, stage)
  participant F as fal.ai (FalGateway)
  participant D as StorePetMedia
  J->>S: media for pet X (stage of X)
  S->>L: lookSlot() (insert-or-ignore)
  alt look row READY
    S-->>J: link: copy storage_path to X's slot,<br/>one broadcast, no HTTP (0 $)
  else not stored yet
    S->>S: X's slot running + look_media_id (waiting)
    S->>L: claim pending|failed → running
    alt claim won
      S->>F: image (edit of earlier look stage / text-to-image)<br/>or video submit (webhook) — budget + ledger (pet_id null)
      F-->>D: result URL (sync / signed webhook)
      D->>L: store looks/{id}/…-{stage}-g{n} → READY
      D->>S: fan-out: link every waiting pet slot
    else another worker has it
      S-->>J: return (the fan-out links X)
    end
  end
  Note over L: failure → fan-out failure (reason copied);<br/>daily retry re-runs the pets, which re-claims the row
```


### 10d′. Paid breeds: colour + shared media per breed + colour (M5-R21, David 2026-10-14)

```mermaid
sequenceDiagram
  autonumber
  actor Parent
  participant App
  participant API as Laravel API
  participant DB as PostgreSQL
  participant Q as Queue
  participant Fal as fal.ai
  App->>API: GET /api/breeds → colours [{key, label}] per paid breed
  Parent->>App: breed + colour (e.g. Labrador, chocolate)
  App->>API: POST /api/parent/generate-pin {breed, colour, origin, age_stage, plan}
  API-->>App: pin + pet_profile.colour (422 colour_invalid)
  Note over API,DB: child pin-login → PairingService::createPet (pairing transaction)
  alt unique_pet_media OFF (default)
    API->>DB: pet_looks (breed, colour_key) — insertOrIgnore, one per pair<br/>pet.pet_look_id, pet.coat_colour, pet_dna = look DNA
    Q->>DB: look row of the stage stored? → link the file (0 $)
    opt first pet of this breed + colour + stage
      Q->>Fal: one image (+ videos after birth), claimed per look row
      Fal-->>Q: result → StorePetMedia → fan-out to every waiting pet
    end
  else ON
    API->>DB: unique DNA v2 (coat_color fixed to the chosen colour)
    Q->>Fal: own image + videos per pet
  end
```

Admin: Feature switches → "Unique AI media per pet" (default off); AI media → Shared looks → Regenerate (one new generation per look row of the stages its active pets are at, for all those pets; other stages stay READY; outcome queued / busy / no active pets / AI off). A paid breed without a colour list still shares (colour from its appearance weights). Free breeds keep §10d.

### 10e. Media per state: key images, loops, transitions (M5-T08, 2026-10-21; loops start-only since 2026-10-23)

```mermaid
flowchart TD
  A[Reference image of the stage<br/>Nano Banana Pro · = idle pose] --> L0[idle loop<br/>Kling 3.0 Pro 5 s<br/>start = reference image · no end frame]
  A --> K{{Key image per state<br/>Nano Banana Pro Edit of the reference image<br/>sleeping · hungry · playing · low_energy · sick …}}
  K --> L1[state loop<br/>start = key image · no end_image_url<br/>same start/end froze the clip — fix 2026-10-23]
  K --> T[transitions idle_to_sleeping / sleeping_to_idle<br/>start = pose A · end = pose B]
  L0 --> T
  subgraph Gate [MediaEntitlementService::usesStateMedia]
    G1[paid full set · profiled · state_media_version 2 · admin switch app_settings.state_media]
  end
  Gate -. decides .-> K
```

```mermaid
sequenceDiagram
  autonumber
  participant S as queueStateVideos (birth / purchase / stored file)
  participant KJ as GeneratePetKeyframe
  participant VJ as SubmitPetStateVideo
  participant Fal as fal.ai (FalGateway · AiSpendGuard)
  participant St as StorePetMedia
  S->>VJ: idle loop (reference image is its pose)
  S->>KJ: key images in preparation order (sleeping, hungry, playing, …)
  KJ->>Fal: queue submit edit(reference image, pose prompt) + webhook — claim, ledger 0.15 $ (2026-10-28: queue, not sync)
  Fal-->>St: signed webhook images[0].url (lost → the first hourly media:sweep ≥ 10 min after submit polls it, timed_out after 2 h) → key image stored → queueStateVideos again
  S->>VJ: that state's loop (start = key image, no end frame — fix 2026-10-23)
  Note over S: transitions only after every first-minutes clip (idle, sleeping, hungry) is on its way
  S->>VJ: transition (start = pose A, end = pose B)
  VJ->>Fal: submit Kling + webhook — claim, ledger 0.56 $
  Note over S,St: shared look (breed + colour): the look rows are made once — every later pet links them (0 $)
```

```mermaid
stateDiagram-v2
  [*] --> Loop: first render — the state's loop (or its key image)
  Loop --> Transition: wanted state changes and A_to_B is stored
  Loop --> Loop: change without a transition clip (crossfade)
  Transition --> Loop: playToEnd / error / 8 s safety — preloaded target loop (paused at frame 0) plays
  Transition --> Loop: state changes again mid-transition (no second transition)
  Loop --> Still: clip missing → key image of THE SAME state (never another state's clip)
  Still --> Loop: clip stored (video_ready)
```

### 10f. School and game phase clips (M5-T09 / M5-T10, 2026-10-21)

```mermaid
flowchart LR
  R[Reference image = stands] --> P{{Pose images<br/>Nano Banana Pro Edit<br/>sit · come · place · door · empty / crouch · catch}}
  R --> SA[school_X_attention<br/>stands → stands]
  R --> SP[school_X_performing<br/>stands → pose of X]
  P --> SP
  P --> SS[school_X_success<br/>pose → same pose]
  R --> BW[ball_waiting] --> BR[ball_running<br/>stands → empty room] --> BF[ball_fetching<br/>empty room → stands]
  R --> WS[wand_stalking<br/>stands → crouch] --> WC[wand_catching<br/>crouch → catch]
  WP[wand_pouncing<br/>retired 2026-11-08: not generated, not required<br/>old rows kept + served]
  subgraph Gate [phaseClipsFor = switch »School & game clips« + usesStateMedia + version 3 + group]
    G[ball: dog · wand: cat · school: training on · 3 s Kling 3.0 Pro, 0.336 $ each · school performing 5 s, 0.56 $ (David 2026-10-23) · PetPhaseClip::RETIRED skipped]
  end
  N[same start + end pose: attention · success · ball_waiting<br/>→ start frame only, motion prompt — fix 2026-10-23]
```

```mermaid
flowchart TD
  T[Trial i of the server schedule] --> A[attention<br/>after trial i-1's praise window]
  A --> PF[performing (stored length: 5 s new, 3 s older — media.phase_seconds)<br/>start = max(prev window end, obey_at − length − 100 ms; clips > 3 s also ≥ cue − 300 ms)<br/>short window → startAtMs into the clip (≤ length), the end lands at obey_at − 100 ms]
  PF --> SU[success: end pose held<br/>obey_at … window_end = praise counts]
  SU --> N[next trial's attention]
  T -->|dog ignores| ST[standing pose from the cue]
  T2[Smooth schedule: trial has perform_at_ms / release_at_ms<br/>2026-10-28, SchoolStage.tsx — all clips mounted once, clock waits ≤ 12 s] --> AL[attention_loop, looping<br/>also through an ignored cue]
  AL -->|perform_at| PF2[performing once, from frame 0]
  PF2 -->|obey_at| SL[success_loop, looping]
  SL -->|release_at| RL[release once: stands up<br/>missing → hard cut]
  RL --> AL
  subgraph Ready [GameMediaReadiness v3]
    RP[play = ball phases + playing + idle]
    RW[wand = wand phases]
    RF[a FAILED phase clip / pose → locked while the hourly recovery runs<br/>2026-11-02: exhausted → SIMPLE mode = classic list, group dropped from phase_groups]
    RS[school = all school phases — start condition<br/>422 media_not_ready, training.media_ready]
  end
```

```mermaid
sequenceDiagram
  autonumber
  participant S as queueStateVideos
  participant K as GeneratePetKeyframe (key + pose images)
  participant V as SubmitPetStateVideo
  participant App as phasePlayer.ts (app)
  Note over S: home first (David 2026-10-28): home key images → pose images right behind them → loops / transitions → games, then school — not part of the preparation (m6)
  S->>K: missing poses of every clip, dispatched in the same call behind the home key images (claim, 0.15 $; switch read fresh before fal; fal queue submit + webhook since 2026-10-28)
  Note over S,V: phase clip only once no home key image is in flight (every home loop submitted)
  K-->>S: webhook → stored → queueStateVideos again
  S->>V: phase clip (start / end = its poses, duration "3"; school performing "5")
  V-->>App: phases[clip] + phase_seconds[clip] in PetUpdated / child state (after the quality check, §10g)
  App->>App: schedule moment → clip once (new instance replays) · missing / picture → pose image
```

### 10f-2. Native game layer + ball v2 (GAMES_SPEC phase 1 app side, 2026-10-30)

```mermaid
flowchart TD
  O[PlayOverlay mode play] --> F{gameLayerAvailable?<br/>RNGH · Skia · Reanimated · Worklets · ExpoHaptics · ExpoAudio}
  F -->|no: older binary / OTA JS| V1[v1 BallGame — PanResponder, never requires ballV2]
  F -->|yes: new store build| L[lazy require ballV2/BallGameV2<br/>load error → v1]
  L --> GS[GameScreen full screen]
  GS --> CD[ClipDeck: one muted player per clip URL, frame 0, hidden<br/>ready = first frames · 12 s → Slika]
  CD -->|onReady| CLK[GameClock = SessionClock starts · useClipQueue.start]
  GS --> PF[PlayField: Skia ball from shared values, UI thread]
  GS --> FB[FeedbackLayer ✓ ✗ ★ round · mask ≥ 85 % → ClipQueue.setMasked]
  GS --> TB[GameTopBar: dots · ★ · GameLine ≤ 32 chars ≥ 2 s · × always - own onClose else the screen exit]
  GS --> Z[Layers = own stacking contexts, GAME_Z: stage 0 · field 2 · feedback 3 · dock 10 · overlay 20 · top 30 · escape 100]
  GS --> EX[Exit: × · Android back - running game, every game: hint only for 4 s, the × stops; card over the game or escape card: back = × · watchdog card × + Nazaj - stage not ready 15 s or a layer crashed · locked × back after 20 s]
  GS --> FX[GameFx: own WAVs + positive haptics<br/>off when settings.game_feedback = false · silent mode respected]
```

```mermaid
stateDiagram-v2
  [*] --> aim: deck ready
  aim --> flying: pull ≥ 30 pt & ≥ 250 pt/s / hold »Vrzi žogo« — ✓ Lep met! · whoosh · bounce · tap
  flying --> call: ball_running ended (held on the empty room)
  call --> returning: »Pokliči!« — ✓ Pridi! · whistle · tap
  call --> returning: 2 s — the dog comes by itself (no cue)
  returning --> rolling: ball_fetching ended — pop, ball rolls to the camera
  rolling --> aim: tap the ball — ★ Ujeta! · chime · success (throws < 3)
  rolling --> aim: 1.5 s / 2.5 s hold mode — nothing (no ✗)
  rolling --> done: 3rd throw — roundDone → one POST /play {kind: play}
  done --> aim: »Še en krog« (round + 1)
  done --> [*]: »Končano«
```

```mermaid
flowchart LR
  W[waiting = ball_waiting_loop<br/>else ball_waiting looping<br/>stand → stand] -->|crossfade ≤ 200 ms| R[running<br/>stand → empty, once]
  R -->|end: holds empty room| H((call))
  H -->|instant, same frame| FE[fetching<br/>empty → stand, once]
  FE -->|instant, same frame| W
  X[ClipQueue rules: never cut a once clip mid-way · crossfade only from a loop into its pose · a pose change = cut only under the feedback mask · clock safety = length + 600 ms]
```


### 10f-3. Cleaning games on the game layer (GAMES_SPEC §6.2, phase 1 app part 2, 2026-10-30)

The drawings (react-native-svg, `MessGraphics`) are in every binary; the games only behind the capability flag. The server sees exactly what it saw before: one request at the end.

```mermaid
flowchart TD
  H[HUD: mess to scrub / »Očisti« · »Pospravi in daj igračo« · cat »Pesek«] --> F{loadMessGames<br/>= gameLayerAvailable?}
  F -->|no: older binary| OLD[CleaningOverlay taps · instant resolve · ScoopOverlay taps<br/>new svg drawings]
  F -->|yes| K{which mess}
  K -->|poop / cat litter_accident / accident| MG[MessGame: stages messStages<br/>poop 1–3 per event → bag · puddle → cloth]
  K -->|chewing| SG[SlipperGame: slipper + 3 flakes → box · toy → dog]
  K -->|cat litter, open uses| SC[ScoopGame: drag scoop → clumps stick → shake up → bag]
  MG -->|bag over each swirl / tap · last → bag ties, flies to bin| MG2[cloth wipe ≥ 90 % wipe.ts · shrinks, dries]
  MG2 --> C1["onCleaned → POST /child/pet/clean (once)"]
  SG --> C2["onResolved → POST /child/pet/resolve-chewing (once)"]
  SC --> C3["sand wave → POST /child/pet/litter/scoop (once) → result card"]
  MG -. first clean of a kind, dog .-> TIP[tip under the top bar ≥ 2.5 s, once per phone<br/>SecureStore petprep.cleaning_tips_seen]
```

### 10f-4. School v2 on the game layer (GAMES_SPEC §4.1, phase 3 app side, 2026-10-31)

```mermaid
flowchart TD
  O[TrainingOverlay: »Začni vajo«] --> F{loadSchoolGameV2<br/>= gameLayerAvailable?}
  F -->|no: older binary| V1["POST /training/start {command}<br/>v1 RunningView (SchoolStage / PetMediaView)"]
  F -->|yes: new store build| S2["POST /training/start {command, rules: 2}"]
  S2 --> R{readTrainingSession → withRulesV2<br/>rounds + mask consistent?}
  R -->|no| V1
  R -->|yes| P["preparing: ClipDeck mounts attention · performing · success<br/>(never release) — rule strip up (whole session, bottom under the token)"]
  P -->|first frames / picture at once / 12 s → picture| RUN[running: SessionClock starts]
  RUN --> TL["schoolFrameAt (server times only)<br/>lead → listening (chip + 👂) → performing (no text) →<br/>window (chip gone; every session → glow + »Zdaj!«) → mask → calm<br/>ignored: chip 1.5 s → »Ne uboga — ne pohvali, počakaj.« + dimmed »Počakaj« token"]
  TL -->|role per step| Q["ClipQueue: attention ⇢ performing (crossfade, same pose)<br/>performing → success at its end (instant)<br/>success → attention = CUT only while masked"]
  TL -->|release_at| M["FeedbackLayer verdict + mask_ms 1200<br/>✓ Bravo! / ✗ Prezgodaj / ✗ Zamujeno"]
  M -->|onMaskChange| Q
  RUN --> TAP["token press-in (bone if treat_token, else ♥)<br/>praise() → first tap of the cue → tapFeedback<br/>drag ≥ 8 pt (TokenDrag): token follows the finger, never a 2nd tap<br/>release → flight to the dog · no »Tapni« hint (2026-11-04)"]
  TL -->|break after round 1| B["»1. krog ✓« + stars · token hidden<br/>»Nadaljuj (3…1)« → round 2 at its start_ms<br/>small »Končaj« while earlyEndOpen()"]
  B -->|Končaj| E["POST /training/finish {taps, ended_after_round: 1}<br/>(clock keeps running)"]
  E -->|200| RES["SchoolResultV2: Bravo! / Dober začetek! / Vaja dela mojstra<br/>per-cue outcomes (waited = green ✓), N practices left, one tip, routine line"]
  E -->|200 + command_learned| MS["milestone (David 2026-11-28): CommandLearnedHero on top<br/>»{ime} zna ukaz »…«!« · pose · badge + burst (reduce motion: static) · chime + haptic<br/>details (stars, rounds) collapsed below the buttons"]
  E -->|422 training_round_two_started / offline| RUN
  RUN -->|duration over| FULL["POST /training/finish {taps}"] --> RES
  FULL -->|command_learned| MS
```

### 10f-5. Wand hunt (simple rule), cuddles v2 and the care games on the game layer (GAMES_SPEC §5, §4.4 C1, §5.5 / §7.7 — phases 2 + 4 app side, 2026-10-31; the wand's simple rule David 2026-11-08)

```mermaid
flowchart TD
  C[CatCareOverlay: »Palica s peresom«] --> F{loadWandGameV2<br/>= gameLayerAvailable?}
  F -->|no: older binary| V1["WandOverlay v1<br/>POST /wand/start (no rules) · ~60 s"]
  F -->|yes| D["WandGameV2: ClipDeck mounts stalking · crouch_loop · catching<br/>»Začni lov« disabled until ready (12 s → picture)"]
  D -->|Začni lov| S["POST /wand/start {rules: 3}"]
  S --> R{readWandHuntSession:<br/>every number present?}
  R -->|no| BAD[»bad response« — never a guessed rule]
  R -->|yes| RUN["running: SessionClock = hunt clock<br/>wandStageAt → ClipQueue (stalk → crouch loop ⇄ catch)"]
  RUN --> G["Pan (UI thread) → the feather follows the finger (not scored)<br/>onPanFinalize = the finger lifted → a let-go · hold mode: »Pusti!«"]
  G --> L["wandHuntAt (mirror of simpleTimeline) → wandCues"]
  RUN --> L
  L -->|cue starts| CUE["👀 badge + 2 s countdown ring · crouch sound · 3 × cue haptic · »Spusti pero!«"]
  L -->|let-go in the window| POUNCE["catch clip + paw arc + swish"]
  POUNCE -->|clip played| STAR["★ (masks the cut back to the crouch loop) + chime + success · »Ujela ga je!«"]
  L -->|too early / no let-go| LOST[the cat loses interest — no ✗; next 👀 2.5 s later]
  RUN -->|"3 catches + 3.5 s, or the last window passed"| FIN["POST /wand/finish {moves: [], releases}"]
  FIN --> RES["result: SERVER stars + the learning line + hint (let_go)<br/>»Še en lov« (not counted) / »Končano«"]

  P[PlayOverlay mode cuddle] --> F2{loadCuddleGameV2?}
  F2 -->|no| CV1[v1: 5 strokes]
  F2 -->|yes| CM["cuddleMachine: slow stroke ≤ 900 pt/s fills a heart 3 s<br/>(too fast → 🐢) → ✋ wait → lift 1 s → 💗 »Še!« → … 3 hearts"]
  CM -->|done once| PLAY["POST /play {kind: cuddle} (unchanged)"]

  O["ChoreOverlay / CareTaskOverlay / ScratchingOverlay"] --> F3{loadCareShell?}
  F3 -->|no| CARD[card screens, unchanged]
  F3 -->|yes| SH["CareGameShell: CatStage full + the SAME input<br/>(BrushArea · scrub · ClawsStage · »Pohvali«)<br/>step on the top line · tap haptic per counted stroke · ✓ per step"]
  SH --> SAME[same finish request and server verdict]
```

### 10g. Clip quality check (David 2026-10-23)

Every new AI clip is a candidate until it passes; the old file stays visible meanwhile. One automatic regeneration per generation chain; a second failure is »Needs review« (not shown, the app's fallback). See ARCHITECTURE *Clip quality check*.

```mermaid
flowchart TD
  W[fal webhook OK] --> D[StorePetMedia: download + faststart]
  D --> SW{mode »Quality check«}
  SW -->|off, video_compression off| SV[stored at once — old behaviour]
  SW -->|off, video_compression on| C
  SW -->|shadow default / serious / enforce| C[candidate_path set<br/>slot running, old storage_path still served]
  C --> J[CheckPetMediaQuality]
  J --> CL{claim pet_media_quality_checks<br/>unique media + generation + trigger}
  CL -->|taken / decided| AP[apply the decided verdict only — never a 2nd measure / spend]
  CL -->|ours| T[technical: ffprobe duration · ffmpeg YDIF frozen / jump / tail motion · end-frame SSIM]
  T -->|fail| F
  T -->|mode serious: only a minor fail| V
  T -->|no ffmpeg| P2[pass, quality unchecked]
  T -->|pass| V{vision profile on + budget?}
  V -->|no| P1[pass, quality passed_technical = not AI-checked]
  V -->|yes| AI[6-frame contact sheet + reference + end image → FalGateway → openrouter/router/vision<br/>purpose quality_check, production budget]
  AI -->|rubric pass| P0[pass, quality passed]
  AI -->|rubric fail| F
  AI -->|error / bad JSON| P1
  P0 & P1 & P2 --> RL{release: video_compression on?}
  RL -->|no| PR[promoteCandidate: candidate → storage_path · one PetUpdated video_ready · look fan-out]
  RL -->|yes| CP[CompressPetMediaCandidate → compressed key, or the original on reject / failure — §19] --> PR
  F{mode?}
  F -->|shadow — default until calibrated| SH[promote anyway: quality shadow_failed = »would fail«<br/>shown · no regeneration · listed for calibration] --> RL
  F -->|serious, David 2026-12-24| SD{serious defect?<br/>people · gear · second / wrong animal · broken body · frozen}
  SD -->|no| SH
  SD -->|yes, first fail| CAP{fits serious_daily_usd + AI budget?}
  CAP -->|no| SH
  CAP -->|yes| R
  SD -->|yes, the retry again| NR
  F -->|enforce| F2{generation == quality_retry_generation?}
  F2 -->|no — first fail| R[ONE auto regeneration: generation + 1, quality_retry_generation = it<br/>SubmitPetStateVideo → normal pipeline + budget guard]
  R --> W
  F2 -->|yes — the retry failed too| NR[»Needs review«: slot failed quality_failed, candidate kept<br/>payload / readiness / preparation = fallback · media:retry, Generate missing, backfill, bulk upgrade, regenerate-frozen skip it]
  NR --> ADM[/admin Pet → AI media: »Open candidate« · »Open contact sheet« · »Approve anyway« (superadmin, audited; with video_compression on through CompressPetMediaCandidate) · »Regenerate« (new chain)<br/>count on dashboard + System health → filtered pet list/]
```

```mermaid
flowchart LR
  CMD[media:quality-check --pet --look] --> DRY{--dry-run?}
  DRY -->|yes| TO[technical only · nothing written · no paid call]
  DRY -->|no| FULL[technical + AI · cost printed first]
  FULL -->|fail, enforce / serious defect in serious| FL[quality = flagged → not shown]
  FULL -->|fail, shadow / minor in serious — never re-queued in serious| SF[quality = shadow_failed → still shown]
  FL & SF -->|--regenerate: cost + budget pre-check| RG[re-queued ONCE as the chain's retry → a 2nd fail = »Needs review« in enforce]
```

### 10h. Still image check before videos (David 2026-11-04)

Every key / pose image (pet slot or look row), item key image and catalogue picture is checked by the vision model before a video is made from it; a regeneration always sends a new seed. Modes (QA #736): item stills enforce, pet stills shadow until calibrated; a »Needs review« still is never claimed again automatically. See ARCHITECTURE *Still image check*.

```mermaid
flowchart TD
  W[fal webhook OK — key / pose / item image / catalogue picture] --> D[StorePetMedia / StoreItemMedia: download]
  D --> M{mode: items stills_mode default enforce ·<br/>pet key / pose pet_stills_mode default shadow ·<br/>life-stage images stage_mode default shadow (12c)}
  M -->|off| ST[stored at once — old behaviour]
  M -->|shadow / enforce| C[candidate_path set · row running · old file still served<br/>loops · transitions · phase clips · item clip wait]
  C --> J[CheckPetMediaQuality → StillQualityService / CheckItemMediaQuality]
  J --> G{vision profile + budget?}
  G -->|no profile / fal off| UC[stored, quality unchecked]
  G -->|no budget| WT[WAIT — nothing claimed or paid<br/>media:sweep / item sweep re-run it hourly]
  G -->|yes| CL{claim check row<br/>row + generation + trigger}
  AI -->|no usable verdict| UE[used unchecked + Log::error<br/>System health »AI media used unchecked«]
  CL -->|decided| AP[apply that verdict — never a 2nd call]
  CL -->|ours| AI[ONE picture → FalGateway → openrouter/router/vision · Gemini 3.8 Flash<br/>quality_check, production budget, ≈ $0.0015 measured, $0.022 reserved<br/>one_animal · legs_ok · no_ghost_parts · scene_ok · clean]
  AI -->|pass / error| P[promoteCandidate → stored · its video follows]
  AI -->|fail| F{mode}
  F -->|shadow| SH[stored, quality shadow_failed]
  F -->|enforce, retries < 2| R[NEW request: generation + 1 · fresh seed · next prompt variant] --> W
  F -->|enforce, 2 retries used| NR[»Needs review«: quality_failed, candidate kept]
  NR --> FB[pose → activity simple mode + alert · item → shown without content + alert · key image → no new loop + 1 Discord post per 15 min with the count]
  NR --> NC[never claimed again automatically — Generate missing, retries, derivative fallback, another pet of the look: 0 $, no alert · QA #736 B1 / M1]
  NR --> ADM[/admin »Approve anyway« · »Regenerate« = new chain + new seed/]
```

```mermaid
flowchart LR
  CR[media:still-check --items<br/>daily 05:13 Ljubljana] --> SEL[READY item key images whose generation was never checked]
  SEL --> V[vision check, $0.022 reserved each<br/>estimate + worst-case regenerations · ≤ 10 regenerations per run]
  V -->|fail, enforce| RG[flagged → new chain, fresh seed → pipeline check → clip remade]
  V -->|pass| OK[quality passed]
  PETS[media:still-check --pets — manual only, --dry-run = count × cost] --> REC[verdict recorded only — shadow_failed shown, never regenerated]
```

### 10i. Item content realism check (David 2026-11-19)

A bought bed came out pasted in (studio-lit, floating, detached shadow) under a big Dobermann lying ON TOP of it. Item key images now use the `item` rubric (animal keys + grounded / integrated / scale), every item clip gets an AI check in the ITEM mode, a clip whose object is wrong regenerates its key image, and flagged files are never shown. Since 2026-11-19 (calm sleep clips + bed fit) sleep / bed clips are calm with a sleep negative prompt, every try is calmer / stricter, and a durable item is given up at once after its last try. See ARCHITECTURE *Item content realism check* and *Calm sleep clips + bed fit*.

```mermaid
flowchart TD
  K[item key image candidate] --> KR{vision · item rubric<br/>one_animal · legs_ok · no_ghost_parts · scene_ok · clean<br/>item_grounded · item_integrated · scale_ok}
  KR -->|fail, enforce, retries left| KN[new key image: fresh seed · stricter variant<br/>try 3 leads with the floor contact]
  KR -->|fail, no retries left| KG[given up at once: bed / bowls / toys without content · media_ready true · counting alert]
  KR -->|pass| KS[key image stored → its clip is submitted<br/>bowls: + the drinking clip, judged on drinking]
  KS --> CC[item clip candidate]
  CC --> T[free technical check · clip mode, default shadow<br/>+ contact sheet 4 frames]
  T --> CA{vision · item_clip rubric<br/>contact sheet + start frame · item mode, default enforce<br/>≈ $0.002–0.005, $0.022 reserved}
  CA -->|no budget| WT[WAIT unclaimed — item sweep re-runs it]
  CA -->|billed error, no verdict e.g. timeout| VE[check released · job retries in 120 s · ≤ 2 per generation, then used unchecked]
  CA -->|answer not the rubric JSON e.g. cut short| UN[used unchecked at once · never repeated]
  CA -->|pass| SHOWN[stored · shown · settle]
  CA -->|fail: object floats / pasted / too small, retries left| RK[key image flagged + regenerated<br/>clip pending, quality_retries + 1] --> K
  CA -->|fail: anatomy / motion / artefacts, retries left| RC[new clip from the same key image<br/>calmer variant per try: bed 0 → 1 »perfectly still« → 2 most static] --> CC
  CA -->|fail, no retries left · bed / bowls / toys| GU[given up AT ONCE 2026-11-19: last passed key image shown as the picture, no clip<br/>media_ready true · one counting Discord alert per 15 min · no review wait<br/>2026-12-24: later rounds after 1 and 3 days, ItemMediaHealer]
  CA -->|fail, no retries left · treats| NR[»Needs review« → heal after 30 min: treats stay locked]
  CMD[media:item-recheck — dry run unless --run] --> SEL[READY key images + clips never decided by the current rubric]
  SEL --> RCH{vision check, trigger recheck}
  RCH -->|fail, enforce| FL[flagged + flagged_at → hidden, PetUpdated per pet, app URL 404 · regenerated · a stored clip: fresh key image chain]
  RCH -->|no verdict| ER[outcome error · nothing recorded · not re-selected]
  SEL -.->|only what an active owner's pet shows now| RCH
  RCH -->|pass| OK[quality passed]
```

## 11. Push notifications (M3-02, 2026-10-05)

### 11a. Escalation → push

```mermaid
sequenceDiagram
  autonumber
  participant T as pets:process-decay (every minute)
  participant E as EscalationService (pet row locked)
  participant N as NotificationService
  participant F as FamilyService
  participant DB as push_notifications
  participant Q as queue "notifications"
  participant J as SendPushNotification
  participant X as Expo Push API
  participant P as Phones (APNs / FCM)
  T->>E: escalate pet (one step per tick)
  E->>E: level up → activities_log + PetUpdated::afterCommit
  E->>N: escalation(pet, type, metric)
  N->>F: phase 1/2 → caretakerRecipients · phase 3 → parentRecipients · illness / game over → both
  Note over N: energy ≤ 30 % (outside quiet hours) → walkReminder(): separate, 1 per local day, not a phase
  alt PUSH_ENABLED=false
    N-->>E: nothing (no row)
  else same pet+type within 30 min (walk: same day) · nobody to reach · quiet hours (phase 1/2/3)
    N->>DB: status suppressed (+ reason) — never sent later
  else quiet hours (illness / game over) · walk before last quiet end + 2 h
    N->>DB: status scheduled, send_after (push:dispatch-scheduled queues it when due)
  else
    N->>DB: status queued (uuid idempotency key, recipient ids only)
    N->>Q: dispatch after commit
  end
  Q->>J: run (unique per notification, 5 tries, backoff 10/30/60/180 s)
  J->>J: still queued? pet locked (not illness/game over) / walk done → suppressed; quiet or too early → held again
  J->>X: POST /push/send, ≤ 100 messages {to, title "PetPrep", body (sl), data {type, pet_id}, priority, channelId, ttl}
  alt PUSH_TOO_MANY_EXPERIENCE_IDS
    X-->>J: tokens per Expo project → one request per project
  else connection / 429 / 5xx
    X-->>J: error → retry (devices with a ticket are skipped)
  else other 4xx
    X-->>J: rejected → failed (no retry)
  else ok
    X-->>J: one ticket per message
    J->>DB: push_tickets (unique notification+device) · status sent
    J->>J: ticket DeviceNotRegistered → device disabled
    X->>P: deliver (Android channel "alarm" for phase 2+)
  end
```

### 11b. Receipts, devices and cleanup

```mermaid
flowchart LR
  S["push:receipts<br/>7,22,37,52 * * * *"] --> CJ["CheckPushReceipts (queue notifications)"]
  CJ --> R{"tickets 15 min – 24 h old,<br/>no receipt yet"}
  R --> GR["POST /push/getReceipts (≤ 1000 ids)"]
  GR -->|"DeviceNotRegistered"| DIS["device_push_tokens.disabled_at"]
  GR -->|"ok / other error"| OK["receipt stored"]
  S --> PR["delete push rows older than 30 days"]
  REG["POST /api/devices (login, app start, token rotation)"] -->|"upsert per (user, token); re-enables;<br/>keeps live family rows (shared phone), moves the rest;<br/>child caller → followed_at = now;<br/>stated locale / hour12 → all rows of the phone;<br/>iOS ≥ 4.2.1 → disables the user's installs of the old Apple team"| DEV["device_push_tokens"]
  DEV -->|"delivery: per token only the latest followed_at child row<br/>gets child pushes; parent rows unfiltered (2026-11-02)"| CJ2
  DEV -.->|"FK cascade"| PAT["personal_access_tokens<br/>(logout · revoke all · prune 4th device)"]
  DEL["POST /api/devices/unregister {expo_push_token} (logout)"] --> DEV
  DS["push:dispatch-scheduled (every minute)"] -->|"scheduled → queued when send_after passed"| CJ2["SendPushNotification"]
  ACC["child / parent account deleted"] --> DEV
```

### 11c. App side

```mermaid
flowchart TD
  SI["sign-in / session restore"] --> AL{"notifications already allowed?"}
  AL -- no --> W["wait for a good moment"]
  AL -- yes --> REG["Android channels default + alarm → Expo token (EAS projectId) → POST /api/devices → token in SecureStore"]
  W --> C0["first dashboard / HUD view of the session"]
  C0 --> PP
  W --> C1["child: contract signed (pet born)"]
  W --> C2["parent: child profile created"]
  C1 --> PP["Slovenian pre-prompt (Alert)"]
  C2 --> PP
  PP -- "Ne zdaj" --> D3["remember 3 days"]
  PP -- "Dovoli obvestila" --> SYS["system permission prompt"]
  SYS -- allowed --> REG
  SYS -- "don't allow" --> END["never asked again (settings)"]
  TAP["push tapped (live or cold start, once)"] --> RO{"role"}
  RO -- child --> HUD["close album, refetch ['child','pet'] → HUD"]
  RO -- parent --> PT["store.pushTarget = {petId} → dashboard opens that child's detail"]
  NZ["Nadzor → Obvestila"] -->|"off"| SYS
  NZ -->|"blocked"| SET["phone settings"]
  LO["logout"] --> UN["POST /api/devices/unregister (≤ 2 s) → POST /api/logout (≤ 5 s)"]
```

## 12. Pet profile and life stages (M5-R01, 2026-10-05)

### 12a. Creation: parent's choice → PIN → pet

```mermaid
sequenceDiagram
  participant P as Parent app
  participant API as Laravel API
  participant DB as PostgreSQL
  participant C as Child app
  P->>API: POST /api/parent/generate-pin {child_id, species?, breed?, origin?, age_stage?, plan?, features?}
  API->>API: GeneratePinRequest (enums; profile not with pet_id)<br/>premium breed → 422 breed_locked
  API->>DB: child_login_pins (+ pet_options {breed, origin, age_stage})
  API-->>P: {pin, mode: new_pet, pet_profile}
  C->>API: POST /api/child/pin-login {pin}
  API->>DB: breed_stage_params → arrival age (puppy 2 · young 9 · adult 36 · senior 108/118)
  API->>DB: pets (unborn, origin, arrival_age_months, life_stage)
  API-->>C: pet {…, profile}
  C->>API: POST /api/child/contract → birth (age clock starts)
```

### 12a2. Species → breed picker in the app (M5-R06-02, 2026-10-08)

```mermaid
flowchart TD
  N["Dodaj otroka → Nov pes / Nov ljubljenček"] --> Q["useBreedCatalogue<br/>GET /api/breeds?features[]=behaviour_events&features[]=training<br/>(+ species_cat only with CAT_UI_READY)"]
  Q -->|"200 + usable"| R["readBreedCatalogue: species in server order,<br/>free breed first, then sort_order"]
  Q -->|"error after 1 retry / malformed"| F["FALLBACK_CATALOGUE: mutt 🆓 + Border Collie 💶"]
  R --> S{"> 1 species?"}
  F --> S
  S -- "no (today: cats hidden)" --> P["plan (free / challenge)"]
  S -- yes --> T["tiles Pes / Mačka (no default)"] --> P
  P --> B["breed list + search (no diacritics, synonyms)<br/>badge Brezplačno / Izziv, locked greyed + note"]
  B --> O["origin + age at arrival (texts per species)"]
  O --> SUM["summary: species · breed · origin · age · plan"]
  SUM --> G["POST /api/parent/generate-pin<br/>{child_id, species, breed, origin, age_stage, plan, features}"]
  G -->|"422 breed_locked / challenge_requires_paid_breed /<br/>breed_species_mismatch / invalid_profile"| B
  G -->|"422 species_unavailable"| INV["invalidate catalogue, clear species"] --> S
  G -->|"200"| PIN["PIN + countdown"]
```

### 12b. Rules of a day (LifeStageService::rulesOn)

```mermaid
flowchart TD
  D["family-local date"] --> A["age at local midnight = arrival_age_months + completed weeks since born_at<br/>(7 local days at the birth's wall-clock time)"]
  A --> S["stage = last starts_at_months ≤ age<br/>(puppy 0 · young 9 · adult 36 · senior 108 / 118)"]
  S --> M["meals_per_day: band of the stage with greatest from ≤ age<br/>(puppy 0 → 4 · 3 → 3 · 6 → 2; young/adult/senior 2)"]
  M --> W{"feed_windows row of the same band?"}
  W -- yes --> W1["4: 07–09 · 11–13 · 15–17 · 19–21<br/>3: 07–09 · 13–15 · 19–21 (2 h, David 2026-10-05)"]
  W -- "no, breed windows match the count" --> W2["breed_configs.feed_windows 06–10 · 17–21"]
  W -- "no, mismatch" --> W3["N derived 2-h windows 07:00…19:00 (logged)"]
  S --> E["exercise minutes: puppy/young 10 × age, capped at adult<br/>adult: BC 120 · mutt 60 · senior 75 %"]
  E --> G["step goal = minutes × 100 (cap: breed_configs.daily_steps_cap)"]
  W1 & W2 & W3 --> Q{"window entirely in quiet hours?"}
  Q -- yes --> PC["parent covers it: tick feeds at start (parent_fed_pet),<br/>never a child routine"]
  Q -- no --> CR["child's feed routine (ledger)"]
  G --> EN["energy = steps / goal · walk routine · pet_daily_walks.goal"]
```

### 12b-2. David's decisions → existing production rows (M5-R01b, one-off migration)

```mermaid
flowchart TD
  R["28 TARGETS frozen in the migration<br/>(= seeder rows with decision 'potrdil David 2026-10-05')"] --> T{"tuple has any<br/>breed_stage_param_changes row?"}
  T -- "yes (admin edit / re-key / delete)" --> SK1["skip — Filament wins"]
  T -- no --> X{"row exists?"}
  X -- "no (fresh DB)" --> SK2["skip — seeder inserts the confirmed row"]
  X -- yes --> V{"value = PR #37 value<br/>or confirmed value?"}
  V -- no --> SK3["skip + warning (changed outside Filament)"]
  V -- yes --> D{"any column differs?"}
  D -- no --> SK4["nothing (idempotent)"]
  D -- yes --> U["UPDATE value / verified = true / notes / data_ref<br/>+ audit row: updated, user_id null,<br/>actor 'system: David decision 2026-10-05'"]
  U --> C["forget LifeStageService cache → profile.data_verified = true"]
```

### 12c. Stage transition and stage images

```mermaid
sequenceDiagram
  participant T as pets:process-decay (tick, row lock)
  participant J as RegeneratePetStageMedia (queue)
  participant MS as PetMediaService
  participant FAL as fal.ai (Nano Banana Pro Edit)
  T->>T: syncStage(): rules of today → life_stage puppy → young
  T-->>J: dispatch after commit (once — lock + ShouldBeUnique)
  J->>MS: startStageTransition(pet)
  MS->>MS: image slot in flight → busy (release 10 min)<br/>already this stage → up_to_date
  MS->>MS: archive stored image → pet_media_history (file kept)
  MS->>MS: reset slot (generation + 1) → GeneratePetReferenceImage
  MS->>FAL: edit {image_urls: [our signed URL of the old image], prompt: same dog, now <stage cue> + new-stage body (STAGE_EDIT_CHANGES) + keep identity only + same room / camera, seed}
  Note over MS,FAL: edit profile off → text-to-image, same seed + DNA traits + stage/origin cues
  FAL-->>MS: images[0].url → StorePetMedia (new file, old one kept)
  alt stage_mode shadow / enforce (David 2026-11-28, default shadow)
    MS->>MS: candidate (pet still shows the previous stage) → CheckPetMediaQuality
    MS->>FAL: vision {image_urls: [previous stage, candidate], rubric stage: same_animal, visibly_older, stage_matches, one_animal}
    alt pass, or shadow
      MS->>MS: store (quality passed / shadow_failed / unchecked + reason)
    else enforce fail, ≤ 2 remakes (budget planned first)
      MS->>MS: generation + 1, fresh seed, prompt_variant + 1 → GeneratePetReferenceImage (edit again)<br/>look row: job of an ACTIVE pet still waiting for it · none → row stays pending (retry_queued, 0 $)
    else retries used up / not affordable
      MS->>MS: keep the last image (shadow_failed, »failed — kept«) + one Discord post per 15 min (count)
    end
  end
  MS->>MS: queueStateVideos(): entitled videos regenerated (older source generation)
```

### 12d. Growth album (M5-R04 part 2, 2026-10-07)

```mermaid
sequenceDiagram
    participant App as App (child / parent)
    participant API as Laravel API
    participant DB as PostgreSQL
    participant Caddy
    App->>API: GET /api/child/pet/growth  |  GET /api/parent/pets/{pet}/growth
    API->>API: policy (caretaker / family parent)
    API->>DB: pet_media_history (oldest first) + current reference image
    API-->>App: growth[] {generation, life_stage, age_months, taken_at, is_current, image_url (signed, 60–90 min)}
    App->>Caddy: GET /api/media/history/{id}?signature=…
    Caddy->>API: signed:relative + PetPolicy::listen
    API-->>Caddy: X-Accel-Redirect (file)
    Caddy-->>App: image
```

### 12e. Puppy socialisation — "Nova izkušnja" (M5-R17, David 2026-10-12)

One "new experience" per program week while the week starts in the puppy stage; never a ledger routine, so it cannot touch the Care Score or the traffic light.

```mermaid
flowchart TD
  P([Child taps 'Nova izkušnja' → picks person / dog / sound / place]) --> API["POST /api/child/pet/socialisation {experience}"]
  API --> L{"Locked for this child?"}
  L -- yes --> L423["423 + state"]
  L -- no --> W{"SocialisationService::weekAt<br/>socialisation_enabled · dog · profiled ·<br/>puppy row at arrival + week index?"}
  W -- no task --> NA["422 socialisation_not_available"]
  W -- task --> D{"socialised_pet rows in this program week ≥ goal (1)?"}
  D -- yes --> WD["422 socialisation_week_done<br/>next_allowed_at = next puppy week / null"]
  D -- no --> Q{"Quiet hours now?"}
  Q -- yes --> QH["422 socialisation_quiet_hours<br/>next_allowed_at = their end"]
  Q -- no --> OK["activities_log socialised_pet (value = experience code)<br/>PetUpdated('socialised_pet') after commit<br/>200 + state.socialisation.done = true"]
  OK --> TL["Parent timeline: 'Nova izkušnja: nov zvok · Mia'"]
  OK --> RP["Child report: socialisation.weeks (done / open / missed)<br/>— not in by_type, daily, missed, Care Score, light"]
```

### 12f. Breed care tasks, parent reminders and the heat warning (M5-R14 / R15 / R18 / R19 / R20, David 2026-10-24)

A task exists only where the breed's source states a frequency (`breed_stage_params` `*_frequency` = [times, period_days]); child tasks are ledger slots like grooming, parent reminders are never scored (but pushed to the parents when a period starts). Existing dogs are switched on from the next family-local midnight once their apps support it; a child task's first period expects only its share (`CareTaskService::timesFrom`); a parent reminder's first one comes one full period after the birth / switch-on.

```mermaid
flowchart TD
  SRC["data.json: source quote with a frequency"] --> SEED["BreedStageParamsSeeder::DOG_CARE_TASKS<br/>*_frequency [times, period_days] · no_walk_in_heat"]
  SEED --> G{"pets.care_tasks_enabled?<br/>(both apps sent care_tasks, new dog)"}
  EX["Existing dog · pets:care-tasks every 5 min<br/>every caretaker child's + a parent's app sent<br/>X-PetPrep-Features: care_tasks (users.client_features)"] --> ON["care_tasks_enabled = true<br/>care_tasks_since = next family-local midnight"]
  ON --> SINCE{"local day starts ≥ care_tasks_since?"}
  SINCE -- no --> NONE
  SINCE -- yes --> G
  G -- no --> NONE["care_tasks [] · care_reminders [] · walk_heat null"]
  G -- yes --> C["Child task: teeth / folds / ears / nails"]
  G -- yes --> PR["Parent reminder: groomer visit / bath"]
  G -- yes --> H["no_walk_in_heat: summer month (hemisphere of the family tz)<br/>11:00–16:00 family time"]
  C --> ST["POST /api/child/pet/care-task/start {task}"]
  ST --> SL{"Pet asleep (PetSleepService)?"}
  SL -- yes --> Q["422 care_task_quiet_hours (next_allowed_at = wake)"]
  SL -- no --> R{"mess · period done · done today ·<br/>another game · quiet hours ahead?"}
  R -- yes --> RF["422 care_task_* / needs_cleaning / care_session_active"]
  R -- no --> S["session (brush 30 s / nails 12 s)"] --> FI["POST …/finish {task, session_id, strokes}"]
  FI --> SC{"CatChoreService::score"}
  SC -- fail --> RJ["200 rejected — no penalty, try again"]
  SC -- ok --> ACT["activities_log brushed_teeth / cleaned_folds / cleaned_ears / trimmed_nails<br/>(actor = child)"]
  ACT --> LED["RoutineLedgerService::careTaskRoutines<br/>times slots due at the period end · fair share · report"]
  PR --> CARD["Parent: CareRemindersCard »Opravljeno«"] --> CF["POST /api/parent/pets/{pet}/care-reminders {task}"]
  CF --> PA["parent_groomer_visit / parent_bathed_pet (actor = parent)<br/>report care_reminders · never a routine / score"]
  PR --> P0{"period 0?<br/>(first period_days after the birth / care_tasks_since)"}
  P0 -- yes --> NOREM["no reminder, no push (David 2026-10-24: first FULL period)"]
  P0 -- no --> PP["Period starts (≤ 24 h ago, not confirmed) → care_reminder push to parents with the app (all if none)<br/>once per task + period · held over quiet hours · already_done at delivery<br/>dogs read by care_reminder_check_at (period end, ≤ 12 h)"]
  H --> HN["walk_heat window → calm note on the HUD + walk tracker<br/>steps still count · no penalty"]
```

## 13. Purchases: RevenueCat → webhook → challenge credit → pet (M3-08 ledger, M3-11 per-pet consumable, 2026-10-07)

The app (M3-07, not built yet) logs in to RevenueCat with `appUserID = <parent user id>`. One purchase of the consumable `petprep_challenge_12w` = one challenge credit of the family, assigned to one pet (PAYMENTS_SPEC P1).

```mermaid
sequenceDiagram
    participant P as Parent app
    participant Store as App Store / Play
    participant RC as RevenueCat
    participant API as POST /api/webhooks/revenuecat
    participant DB as PostgreSQL
    participant Q as broadcasts queue → Reverb
    participant A as Parent API
    P->>Store: buy petprep_challenge_12w (49,99 €, consumable) for pet X
    Store-->>RC: receipt
    RC->>API: {event: {id, type, app_user_id, product_id, transaction_id, …}}<br/>Authorization: Bearer secret
    API->>API: no secret → 503 · wrong → 401 (constant time, before validation)
    API->>DB: purchase_events has event.id? → 200 duplicate, stop
    rect rgb(235, 240, 250)
    Note over API,DB: one transaction
    API->>DB: INSERT purchase_events (unique event_id)
    API->>DB: app_user_id / original / aliases → first PARENT → family (none → unknown_user)
    API->>API: SANDBOX and not accepted → sandbox_ignored · other product → unknown_product
    API->>DB: lock families row
    API->>DB: INSERT challenge_credits (one per purchase event)
    alt M6-U01: intent of the buying parent current at purchased_at, pet eligible, and NOT (free pet while exactly one pet is payment_required)
      API->>DB: consume intent (webhook) → lock pet → credit.pet_id, assigned_via=intent → pet paid (a free pet is upgraded first)
    else intent for a free pet but the family's only pet waits behind the payment lock (QA #978 b)
      API->>DB: consume intent; old rule → that pet paid (assigned_via=webhook); after commit Discord alert intent_overridden
    else no usable intent (every older app): family has exactly ONE active unpaid challenge pet
      API->>DB: lock pet → credit.pet_id, assigned_via=webhook → pet paid (purchase), payment lock lifted
    end
    API->>DB: purchase_events.outcome = granted
    end
    API-->>RC: 200 {received, duplicate, outcome}
    API-)Q: PetUpdated('challenge_paid') when a pet was paid (after commit)
    P->>A: POST /api/parent/pets/X/challenge/activate
    alt pet already paid by a purchase (webhook was first)
      A-->>P: 200 {status: already_active, plan, credits_available}
    else oldest available credit of the family
      A->>DB: lock family → pet → credit; assign; pet paid; unlock
      A-->>P: 200 {status: activated, plan, credits_available}
      A-)Q: PetUpdated('challenge_paid')
    else no credit yet (webhook not arrived)
      A-->>P: 409 no_credit → retry shortly / poll GET /api/parent/billing
    end
```

> **M6-T01 (2026-12-07):** for a new build (`trial_v1`) the family's first pet is in `LegacyTrial` (status `trial`) for 7 days from birth, then Locked until a purchase — same states and transitions as a pre-M3-13 trial.

Challenge status of a pet (M3-11; **M3-13, David 2026-10-08: no free trial** — derived only by `Pet::challengeStatus()`; a `free` pet has none). `LegacyTrial` exists only for pets born before M3-13 (kept until `trial_ends_at`) and as the kill-switch status (`payments.enforced` false):

```mermaid
stateDiagram-v2
    [*] --> UnbornUnpaid: PIN with plan challenge (status payment_required — buy first, lock reason stays contract_required)
    note right of UnbornUnpaid: M6-U02 (U4 / K3) — also the mutt / domestic cat when the parent build declared free_breed_challenge; old builds: free plan (M5-F03)
    UnbornUnpaid --> Paid: credit assigned before birth (activate · webhook intent / auto-assign · held credit at the contract when it is the only unpaid pet)
    FreeBorn --> Paid: M6-U01 upgrade (activate or webhook with intent): plan challenge, challenge_started_at = purchase, the 12 weeks start now, age stays, challenge_score_kept = the parent's choice (M6-U03)
    Paid --> FreeBorn: refund of an upgraded free pet (or a mutt) → free plan, challenge_started_at cleared
    UnbornUnpaid --> Locked: contract signed = birth, trial_ends_at = born_at, lockAtBirth (payment_locked_at = birth, status period from birth, push parents + child, one PetUpdated signed_contract)
    Locked --> Paid: credit assigned → lock lifted, applyThaw, the 12 weeks start now (lock time is not program time)
    LegacyTrial --> Paid: credit assigned
    LegacyTrial --> Locked: tick at trial_ends_at (locked from trial_ends_at), push parents + child
    Paid --> Locked: refund (unless 12 weeks done → stays Paid, a pre-M3-13 pet inside its old trial → LegacyTrial)
    note right of Locked: like a hard stop: no decay, escalation, illness, game over, walk illness, behaviour, training decay
    LegacyTrial --> GameOver: 24 h neglect (game over is never unlocked by a purchase, P7)
    Paid --> GameOver: 24 h neglect
    GameOver --> [*]
```

Day-7 upgrade reminder of a free pet (M6-U02, FREE_PET_UPGRADE_SPEC U5 / D1 — `UpgradeReminderService`, a stage of `pets:process-decay`):

```mermaid
flowchart TD
    T[tick: free, born, active, not game over, profiled pet; sent_at null; next_check_at due] --> U{still an upgradeable free pet?}
    U -- no --> N[next_check_at = never]
    U -- yes --> D{now vs due = contract + 7 pet-local days}
    D -- before --> W[next_check_at = due]
    D -- "≥ due + 24 h" --> N
    D -- inside the 24 h window --> L{hard stop / ill?}
    L -- yes --> R[look again in 5 min]
    L -- no --> C{one child acted on ≥ 5 of the 7 pet-local dates? signed_contract does not count}
    C -- no --> N
    C -- yes --> S[row lock: sent_at = now, child_id, next_check_at = never]
    S --> P[one push upgrade_reminder to the parents — held over quiet hours, suppressed at delivery if bought / locked]
    S --> K[dashboard pets.upgrade_reminder for 7 days → card opens the upgrade paywall]
```

Credit lifecycle:

```mermaid
stateDiagram-v2
    [*] --> Available: INITIAL_PURCHASE / NON_RENEWING_PURCHASE of the consumable
    Available --> Assigned: activate (oldest first; M6-U01 also upgrades a free pet) · webhook with the parent's intent (M6-U01, assigned_via intent) · webhook auto-assign without intent (exactly one unpaid challenge pet) · at birth (M3-13, assigned_via birth: the born pet is the only unpaid one)
    Available --> Available: still unassigned 10 min after the webhook in a family waiting for it → one Discord alert (M6-U01 safety net)
    Available --> Available: TRANSFER → moves to the receiver family
    Assigned --> Assigned: TRANSFER (recorded, stays with its pet) · pet deleted (pet_id null, still used — P5: deletion of a paid, unfinished pet needs acknowledge_paid_challenge)
    Available --> Revoked: refund (CANCELLATION without expiration / REFUND, matched by transaction_id)
    Assigned --> Revoked: refund → pet Locked (a pre-M3-13 pet inside its old trial → LegacyTrial)
    Revoked --> [*]
```

Purchase intent → store → webhook → activate (M6-U01, FREE_PET_UPGRADE_SPEC §5.3, David »da« 2026-11-10 — new app builds; older builds skip the intent and keep the old flow above):

```mermaid
sequenceDiagram
    autonumber
    participant P as Parent app (new build)
    participant A as API
    participant S as Store (RevenueCat SDK)
    participant RC as RevenueCat
    participant DB as PostgreSQL
    P->>A: POST /api/parent/pets/X/challenge/intent
    alt pet eligible (unpaid challenge pet or upgradeable free pet)
      A->>DB: lock family → pet; supersede the parent's open intents; INSERT intent (expires +30 min)
      A-->>P: 201 {intent_id, pet_id, expires_at}
    else refused / offline
      A-->>P: 422 reason / network error
      P-->>P: intent_failed — store sheet NOT opened, nothing charged
    end
    P->>S: purchasePackage(petprep_challenge_12w)
    S->>RC: purchase
    RC->>A: POST /api/webhooks/revenuecat (app_user_id = parent id) — maybe late
    A->>DB: credit; intent valid at purchased_at → consume, assign to pet X (free pet: upgrade, challenge_started_at = now, challenge_score_kept = intent.keep_score)
    A-)P: PetUpdated('challenge_paid')
    P->>A: poll GET /api/parent/billing (5 × 2 s)
    P->>A: POST …/X/challenge/activate if X not paid yet (idempotent: already_active / 409 no_credit)
    Note over P,A: Next launch: credits_available > 0 and a pet that can take it → »Imate neporabljen nakup — izberite ljubljenčka«
    Note over A: Every 5 min: credit unassigned > 10 min in a waiting family → one Discord alert (billing:unassigned-credits-check)
```

## 14. Responsibility Certificate: challenge end → push → parent generates the PDF (M2-01d, David 2026-10-12)

```mermaid
flowchart TD
    T["pets:process-decay (every minute)<br/>… → closeDueDays() → processCompletions()"] --> C{"per active caretaker<br/>of a challenge pet"}
    C -->|"84 program days reached + end day closed<br/>(payment lock excluded, ends ≥ launch)"| S["final Care Score<br/>routines ≤ local end date (incl.)"]
    C -->|"game over before the end"| G["report · game_over<br/>(end = game over)"]
    C -->|"still running / free plan"| N["nothing"]
    S -->|"≥ 70"| Cert["certificate<br/>number PP-YYYY-NNNNNN"]
    S -->|"< 70"| L["report · low_score"]
    Cert --> R[("challenge_certificates<br/>one row per (pet, child)")]
    L --> R
    G --> R
    R --> P["push challenge_completed → parents<br/>{type, pet_id} only, once"]
    P --> A["parent app: GET /api/parent/certificates"]
    A -->|"certificate"| Gen["POST …/{id}/generate<br/>locale en|sl, child_name, pet_name"]
    Gen --> PDF["dompdf → private disk 'certificates'<br/>(regenerate keeps number, score, dates)"]
    PDF --> U["signed pdf_url (60–90 min)<br/>GET /api/certificates/{id}/pdf"]
    U --> Parent["parents of the family"]
    U --> Child["the child (child state `certificate`)"]
    A -->|"report"| Rep["parent sees score + reason;<br/>child only 'challenge finished'"]
```

## 15. »Ali si vedel?« breed facts: git → import → admin approval → apps (M5-R09b, 2026-10-12; child app M5-R09c, 2026-10-13)

```mermaid
flowchart TD
    W["content agents write + verify<br/>docs/research/breed-facts/&lt;breed&gt;.json<br/>(status draft | verified, verbatim quote)"] --> CP["copy byte for byte →<br/>backend/database/data/breed-facts/<br/>(BreedFactImportTest: must match)"]
    CP --> I["php artisan breeds:import-facts<br/>(manual; --dry-run first)"]
    I -->|"any error in a file<br/>(mutt / domestic cat, status approved, lengths, sources…)"| X["file rejected, nothing written"]
    I -->|"upsert by key"| DB[("breed_facts")]
    I -->|"approved + content changed"| RE["back to the file's status,<br/>approval cleared"]
    RE --> DB
    DB --> AD["/admin → Breed facts<br/>draft → verified → approved<br/>(superadmin, bulk for verified)"]
    AD --> DB
    DB -->|"approved only"| API1["GET /api/breeds/{breed}/facts"]
    API1 -->|"child token: child facts of own pet's breed,<br/>no source_url"| CH["child: Moja pasma (R09c)"]
    API1 -->|"parent token: both audiences, family breeds,<br/>source_url, not_vet_reviewed, read_by_children"| PA["parent: Vodnik po pasmi (R09d)"]
    DB -->|"next unread child fact"| FOD["GET /api/child/fact-of-the-day<br/>may_auto_show: ≤ 2 / program week,<br/>≥ 2 local days apart, not day 1, not locked,<br/>picture stored, not quiet hours"]
    FOD --> APP{"app (R09c useFactMoment): calm moment?<br/>no care in flight, newest care accepted 3.5 s – 2 min ago, metrics ≥ 50 %,<br/>no mess / lock / overlay / sheet, not asleep,<br/>≥ 10 s since the app opened, not asked today"}
    APP -->|"yes"| SHOWN["POST …/fact-of-the-day/shown<br/>(breed_fact_shows, idempotent per local day)"]
    SHOWN -->|"200 recorded / already_shown<br/>and still calm"| SHEET["FactSheet opens"]
    SHOWN -->|"already_shown / 422 refused<br/>(not an error): write state, open nothing"| NONE["nothing opens"]
    APP -->|"no"| CHIP["chip »Nekaj novega o tvoji pasmi«<br/>(only may_auto_show && !shown_today — option A;<br/>gone after a read today / family midnight)"]
    CHIP -->|"tap = today's card:<br/>open + POST …/shown (refusal ignored)"| SHEET
    BOOK["settings row »Ali si vedel?«<br/>(raspberry dot on row + gear = unread)"] --> GUIDE["BreedGuideScreen »Moja pasma«<br/>search (diacritic-insensitive), categories"]
    GUIDE -->|"tap a fact"| SHEET
    SHEET --> READ["POST /api/breed-facts/{fact}/read<br/>(breed_fact_reads, idempotent)"]
    CHIP --> READ
```

## 16. First birthday (M5-T13, APP_REFINEMENT_SPEC §9, 2026-10-21)

```mermaid
sequenceDiagram
  participant Tick as pets:process-decay (minutely)
  participant S as PetBirthdayService
  participant DB as pets
  participant N as NotificationService
  participant App as Child / parent app
  Tick->>S: processDue() — born, profiled, arrival < 12 m, not celebrated, birthday_next_check_at ≤ now
  S->>S: birthdayAt = anniversary(programBirth, 12 − arrival weeks)<br/>(payment locks before it shift it; open lock counts until now)
  alt local date in the future
    S->>DB: birthday_next_check_at = family-local 00:00 of that date
  else date passed / no birthday
    S->>DB: birthday_next_check_at = 2999-12-31
  else today but hard stop / illness / payment lock
    S->>DB: birthday_next_check_at = now + 5 min
  else today
    S->>DB: lockForUpdate → birthday_celebrated_at = now (once)
    S-->>App: PetUpdated pet_birthday (birthday {date, is_today, celebrated})
    S->>N: petBirthday → children + parents, held over quiet hours<br/>(title = pet name, data {type, pet_id})
  end
  App->>App: is_today → party hat over the pet all day; card once per pet<br/>(safe cake, sourced tip); parent line in child detail
```

## 17. Adapted mode: parent-logged walks and consent withdrawal (M5-T12, David 2026-10-21)

```mermaid
sequenceDiagram
  participant P as Parent app
  participant C as ChildProfileController
  participant W as PetActivityService::logParentWalk
  participant S as ChildProfileService::setAdaptedMode
  participant DB as users / pets / pet_daily_steps / parent_walk_entries
  P->>C: POST /parent/children/{child}/walks {minutes 1–240, local_date, entry_id}
  C->>W: family + adapted mode checked, active pet found (else 404 / 422)
  W->>DB: lock child row → lock pet row (same order as the switch)
  alt entry_id exists
    W-->>C: same pet + day + minutes → 200 unchanged (original entry), else 409 entry_id_conflict
  else switch off / pet locked / cat / not the family's today
    W-->>C: 422 adapted_mode_off · 423 reason · 422 steps_not_applicable · 422 date_not_allowed
  else sum of the day's minutes + minutes > 240
    W-->>C: 422 daily_limit_reached {remaining_minutes}
  else
    W->>DB: steps = minutes × 100 → child's day row (steps, manual_steps, manual_minutes) + entry + parent_logged_walk
    W->>DB: today only: daily_step_count / energy / walked_pet (actor child) — past days never written
    W-->>C: 201 accepted {entry, steps_today} (+ PetUpdated parent_logged_walk)
  end
  P->>S: PATCH /parent/children/{child}/settings {adapted_mode: false}
  S->>DB: lock child row → flag false → lock pets of its push rows (id order) → pet_daily_steps unit pushes → steps
  S-->>P: 200 (one PetUpdated caretaker_settings_changed); counts, points and Care Score unchanged, logged walks kept
```

## 18. App error reports: app → own server → System health / Discord (M5-05, David 2026-10-19 »no Sentry«, built 2026-10-24)

No third-party SDK; release builds only. The report carries technical facts only; the server keeps the role of the token, never the user.

```mermaid
sequenceDiagram
  participant B as Error boundary / ErrorUtils / Hermes tracker / PetMediaView player (pet-media)
  participant R as modules/errorReporting (reporter)
  participant Q as Queue file (max 20, dedupe 10 min)
  participant S as POST /api/app-errors
  participant DB as app_error_fingerprints / _reports / _hours
  participant J as SendAppErrorAlert (queued)
  participant D as Discord
  Note over R,S: switch »App error reports« (app_settings, default OFF) ← GET /api/user app_error_reports — off: nothing queued, nothing stored
  B->>R: reportAppError(scope, error) — never throws
  R->>Q: buildReport (scrubbed name / message ≤ 500 / stack ≤ 2 KB, versions, platform, screen name) + session role → write sync (cache folder)
  Note over R,Q: same error within 10 min → skipped; > 20 → oldest dropped
  R->>S: flush (2 s after a report · 5 s after launch · on foreground), oldest first, 10 s timeout, token only if the role still matches, silentStatus
  alt 204 / 4xx for good
    R->>Q: remove
  else offline / 429 / 5xx
    R->>Q: keep — backoff (Retry-After, else 60 s doubling ≤ 30 min)
  end
  S->>S: body ≤ 16 KB · throttle (signed in 30/min per IP + per user; signed out 10/min + 300/day per IP) · validate · token → role only (never 401)
  S->>DB: scrub → fingerprint(name, message, first frame); > 200 new / h → overflow · upsert fingerprint +1, (version, platform) row +1 + sample, hour +1
  alt new fingerprint or hourly bucket = 20
    S->>J: dispatch(app_error_new | app_error_spike) on queue alerts
    J->>DB: claim last_alerted_at (≤ 1 per fingerprint per 24 h); > 10 posts / h → counted, one suppressed summary
    J->>D: embed: name, message, scope, versions, platforms, 24 h count — no user / family / pet
  end
  Note over DB: system-health:prune (03:29 UTC) deletes everything not seen for 30 days · /admin/system-health »App errors« (superadmin, 24 h / 7 d)
```

## 19. Stored video compression: one file → new key → swap → original after the grace period (David 2026-10-30, QA #450)

`media:compress` (hourly :37, 22:00–06:00 Ljubljana, only while `app_settings.video_compression` is on). ARCHITECTURE *Stored video compression*.

```mermaid
sequenceDiagram
  autonumber
  participant S as Scheduler (media:compress)
  participant V as VideoCompressionService
  participant DB as PostgreSQL (pet_media, pet_media_derivatives)
  participant D as Media disk (local / pet_media_s3)
  participant F as ffmpeg (nice, prlimit 2 GB)
  S->>DB: switch video_compression (fresh) — off → stop
  S->>V: cleanupTempFiles (older than 1 h) · recoverInterrupted · deleteCompressedOriginals
  V->>DB: rows `replacing`: new key there with expected size → swap, else drop key + marker (never a failure)
  V->>DB: originals past 180 min and unreferenced → delete file, original_path = null
  loop candidates (chunkById, owner rows only, until limit / 600 s / 3 failures in a row)
    V->>D: copy original → temp file
    V->>F: ffprobe source (no audio) · encode CRF 21 slow, same size + fps · ffprobe result · ssim (stats per frame, 1 thread)
    alt saving < 30 % or SSIM < 0.98 or a frame < 0.95 or size / frames / duration differ
      V->>DB: compression_status = rejected (original stays, never tried again)
    else accepted
      V->>DB: marker: compression_status = replacing, target = name-c.mp4 + bytes (only if the row still holds the file)
      V->>D: write name-c.mp4
      V->>DB: ONE transaction, owner row locked: owner + pool rows storage_path / bytes → new key, derivatives source_path → new key, original_path = old
      Note over DB,D: new path → new signed URL v → the app's mediaFileCache downloads the smaller copy once
    end
  end
  Note over S: 3 failures in a row = system fault → stop, nothing recorded · media:disk-report is read-only
```

New clips (David 2026-10-30, `feat/media-compress-on-store`) are compressed in the pipeline before they are shown:

```mermaid
sequenceDiagram
  autonumber
  participant SP as StorePetMedia
  participant Q as CheckPetMediaQuality
  participant C as CompressPetMediaCandidate
  participant DB as pet_media
  participant D as Media disk
  SP->>D: download → candidate key (staged also with the check off while compression is on)
  SP->>Q: dispatch
  Q->>Q: verdict (or check off)
  alt video_compression on and an MP4 not tried yet
    Q->>C: dispatch (quality, reason)
    C->>D: encode candidate (veryfast, CRF 21) → measure (saving, SSIM, frames)
    alt accepted
      C->>D: write candidate-c.mp4
      C->>DB: row lock: candidate_path → new key, compression_* = compressed
      C->>DB: promoteCandidate(new key) → ready, shown
      C->>D: delete the original candidate (never shown)
    else rejected / ffmpeg failed / job gave up
      C->>DB: compression_status rejected / failed → promoteCandidate(original)
    end
  else switch off
    Q->>DB: promoteCandidate(original) as before
  end
```

## Time zone per pet — change flow (David 2026-11-09)

```mermaid
sequenceDiagram
  participant P as Parent app (Nadzor row / dashboard banner)
  participant API as PUT /api/parent/pets/{pet}/timezone
  participant S as PetTimezoneService
  participant DB as PostgreSQL
  P->>API: {timezone: "Europe/Lisbon"} or {timezone: null} (= po družini)
  API->>API: UpdatePetTimezoneRequest (normalise, timezone:all)<br/>PetPolicy@changeTimezone (parent of the family, else 403)
  API->>S: change(parent, pet, zone|null)
  S->>DB: BEGIN · families row FOR UPDATE · pets row FOR UPDATE
  alt same value
    S-->>API: no-op (200)
  else effective zone unchanged (pin / unpin)
    S->>DB: pets.timezone = value (not counted)
  else clock moves
    S->>S: < 24 h since pets.timezone_changed_at → 422 timezone_change_too_soon
    S->>S: closeOldDay (old zone: walk row, step reset —<br/>inactive / game over: nothing; frozen: no walk illness)
    S->>S: pets.timezone = value · settleNewZone<br/>(same date → step day continues; close pointer → now)
    S->>DB: save · timezone_changed_at = now
  end
  S->>DB: COMMIT
  S-->>P: PetUpdated pet_timezone_changed (after commit) · 200 {pet_id, timezone, timezone_follows_family}
  Note over S,DB: PUT /api/parent/settings (family zone) moves only pets with pets.timezone null<br/>and never stamps pets.timezone_changed_at
```

## Quiet hours per pet + 12 / 24 h clock (David 2026-11-16)

Which schedule a rule reads, how the school window's days are checked (David 2026-11-22), and how a change takes effect. Every rule (decay ×0.1, sleep, pushes, messes, parent-covered meals, puppy morning rule, routines, care tasks, games / school) goes through `Pet::quietHours()`.

```mermaid
flowchart TD
  R[Any rule of pet X] --> Q["Pet::quietHours()"]
  Q --> O{pets.own_quiet_hours set?}
  O -- yes --> OWN["QuietHours::forPet (unsaved, save() refuses)"]
  O -- no --> F{family quiet_hours row?}
  F -- yes --> FAM[the family row]
  F -- no --> DEF[QuietHours::DEFAULTS 21:00–07:00]
  OWN --> RI["readIn(pet.effectiveTimezone())"]
  FAM --> RI
  DEF --> RI
  L["RoutineLedgerService::loadInputs (batch)"] -->|same order| RI
  RI --> W["isQuietNow(t) on the pet's clock"]
  W --> BT{"inside bedtime?"}
  BT -- yes --> QUIET[quiet]
  BT -- no --> SW{"inside school window?"}
  SW -- no --> NORMAL[not quiet]
  SW -- yes --> SD{"pet-local ISO weekday of t in school_days?<br/>(default 1–5 = Mon–Fri, [] = never — David 2026-11-22)"}
  SD -- yes --> QUIET
  SD -- no --> NORMAL
  W -.-> NB["nextBoundaryAfter: bedtime + school times (none when school_days = []),<br/>+ every local midnight when school applies on some days but not all"]
```

```mermaid
sequenceDiagram
  participant P as Parent app (pet settings: »Tihe ure: kot družina / lastne ure«)
  participant API as PUT /api/parent/pets/{pet}/quiet-hours
  participant S as PetQuietHoursService
  participant DB as PostgreSQL
  P->>API: {quiet_hours: {school_start…, is_active, school_days?}} or {quiet_hours: null}
  API->>API: UpdatePetQuietHoursRequest (H:i, school_days 1..7 else 422 school_days_invalid) · PetPolicy@changeQuietHours (else 403)
  API->>S: change(parent, pet, values|null)
  S->>DB: BEGIN · families FOR UPDATE · pets FOR UPDATE
  alt same value
    S-->>API: no-op (no broadcast)
  else changed
    S->>DB: pets.own_quiet_hours = values|null
    S->>DB: INSERT quiet_hours_changes (scope pet, before → after, parent, User-Agent, features)
  end
  S->>DB: COMMIT
  S-->>P: PetUpdated pet_quiet_hours_changed · 200 {pet_id, quiet_hours, quiet_hours_follow_family}
  Note over S,DB: Like a family change: no catch-up, no recompute — the next tick reads the new schedule,<br/>closed days stay. PUT /api/parent/quiet-hours never moves a pet with its own hours.
```

```mermaid
sequenceDiagram
  participant N as NotificationService::deliver
  participant D as device_push_tokens (+ user.time_format)
  N->>N: actionCopy → replace.time = "17:00" (ClockText::at, pet clock)
  loop each phone
    N->>D: users.time_format (24h / 12h) · auto → device.hour12 (null → 24 h)
    alt 12 h
      N->>N: ClockText::to12h → "5:00 PM" / "5:00 pop."
    end
  end
```


## Website gift voucher redemption with web sign-in (M6-S01b, David 2026-11-11 22:20)

The parent signs in on `petprep.si/redeem` with the same account as in the app (no e-mail field for the code), then enters the code. The app never gets a code field. Google / Apple use a full-page OIDC redirect (`id_token` in the fragment, no provider script on the site); only the WEBSITE client ids are accepted, and only by this endpoint.

```mermaid
sequenceDiagram
  autonumber
  participant B as Browser (petprep.si/redeem)
  participant G as Google / Apple
  participant API as api.petprep.si
  participant DB as PostgreSQL
  alt Google / Apple
    B->>G: location.assign(authorize?client_id=<website id>&nonce=sha256(raw)&state)
    G-->>B: petprep.si/auth/return#id_token=…&state=…
    B->>API: POST /api/web/parent-session {method: google|apple, id_token, nonce: raw}
    API->>G: JWKS (cached) — before any transaction
    Note over API: aud ∈ web ids only · nonce required · replay guard (cache)
    API->>DB: user_social_accounts (provider, sub) — READ ONLY (none → 404 account_not_found)
  else e-mail + password
    B->>API: POST /api/web/parent-session {method: password, email, password}
    Note over API: account lock 5 failures / 15 min (any IP) · Hash::check · identical 401
  end
  Note over API: gift switch off → 503 unavailable first · not a parent / no family → 403 not_parent
  API->>DB: tx: delete web tokens beyond the newest 2 · create token ["gift:redeem"], expires +15 min
  API-->>B: 200 {token, abilities: ["gift:redeem"], expires_at, expires_in: 900} (no user data; kept in JS memory)
  B->>API: POST /api/gift/redeem {code, locale} · Bearer <web token>
  Note over API: RequireWebSession: only a web token (app tokens → 401) · family = token's parent's
  Note over API: M6-S09 — the code is ours: lookup by sha256(canonical code), no external call
  API->>DB: tx (voucher → family locks): checks · voucher redeemed · one web_gift credit
  API-->>B: 200 {status: redeemed, already}
  opt sign out
    B->>API: DELETE /api/web/parent-session · Bearer <web token> → 204 (app tokens never deleted)
  end
  Note over API: Any other API route with a web token → 403 token_scope (RestrictWebSessionTokens)
```

## Website shop purchase (M6-S09, David 2026-11-17 — Stripe Managed Payments)

The website never sees card data; Stripe (Link) is the seller. Fulfilment has one path (`ShopFulfillment::fulfill`) that both the webhook and the thank-you page call — whichever arrives first wins, the other finds the order done.

```mermaid
sequenceDiagram
  autonumber
  participant B as Browser (petprep.si)
  participant API as api.petprep.si
  participant S as Stripe (Link)
  participant DB as PostgreSQL
  participant Q as emails:send (every minute)
  participant M as mail.datavallis.com
  B->>API: POST /api/shop/checkout {product, locale, success_path, cancel_path}
  Note over API: product switch on? · paths on petprep.si only
  API->>S: POST /v1/checkout/sessions (managed_payments, PetPrep branding, metadata)
  API-->>B: {url} → redirect to Stripe Checkout
  B->>S: pays (card / Apple Pay / Google Pay / Link)
  S-->>B: redirect success_path?session_id=cs_…
  par webhook
    S->>API: checkout.session.completed (Stripe-Signature)
    API->>DB: stripe_events (event.id once)
    API->>S: GET session + line items (outside any transaction)
    API->>DB: tx: order paid · number · voucher PP-XXXX-XXXX-XXXX (gift) · e-mail queued (full HTML)
  and thank-you page
    B->>API: GET /api/shop/orders/{session}
    API->>S: (only if not fulfilled yet) GET session → same fulfilment
    API-->>B: code · valid until · signed PDF links · masked e-mail
  end
  Q->>DB: claim due rows (FOR UPDATE SKIP LOCKED)
  Q->>DB: order refunded meanwhile? → cancelled, not sent
  Q->>M: SMTP (smtps 465) · code token → real code · voucher PDF built now
  alt recipient refused (550 / 551 / 553, 5.1.x)
    Q->>DB: failed → Discord alert (ids only)
  else mail server down / login refused (connection, 421, 530 / 535)
    Q->>DB: this row retried · rest of batch back to queue untouched · 1 alert / hour
  else temporary error
    Q->>DB: retry after 5 / 30 / 120 / 360 / 1440 min, then failed + alert
  end
  opt refund / dispute (David in Stripe, or Link ≤ 60 days)
    S->>API: charge.refunded / charge.dispute.*
    API->>DB: order → voucher → family → credit → pet: refunded / disabled, credit revoked · pending e-mails cancelled
  end
```

## »Moj pravi ljubljenček« — real pet data and access (M6-P02, 2026-12-13)

```mermaid
erDiagram
  families ||--o{ real_pets : "up to 5"
  pets |o--o{ real_pets : "from_pet_id (certificate)"
  real_pets ||--o{ real_pet_tasks : "up to 12 (presets by species)"
  real_pet_tasks ||--o{ real_pet_task_checks : "one per family day"
  users |o--o{ real_pet_task_checks : "who ticked (child or parent)"
  real_pets ||--o{ real_pet_reminders : "up to 30"
  real_pets ||--o{ real_pet_entries : "weight / walk / health"
  real_pet_reminders |o--o{ real_pet_entries : "done → health entry, next date += repeat_days"
```

```mermaid
flowchart LR
  A[app: GET /api/user] -->|real_pet true?| B{admin switch real_pet<br/>off · test families · everyone}
  B -- off --> C[area hidden · writes 403 real_pet_unavailable]
  B -- on --> D[parent: /api/parent/real-pets… full CRUD]
  B -- on --> E[child: /api/child/real-pets · tick / untick own]
  D & E --> F[(real_pets* — family zone days)]
  F --> G[export real_pets · deleted with the family — never gated]
  F --> H[real-pets:remind every 15 min<br/>health 08–20 · streak 19–21, family zone]
  H -->|claim health_push_on / streak_push_on| I[SendRealPetPush → parents' devices only<br/>data type real_pet_reminder, real_pet_id]
  RC[RevenueCat webhook<br/>real_pet_products] --> S[(real_pet_subscriptions<br/>one row per family)]
  S --> AC{RealPetAccess<br/>gate subscription_required?}
  AC -- off --> P1[preview: read + write]
  AC -- on, expires_at > now --> P2[subscribed: read + write]
  AC -- on, none / lapsed --> P3[read-only · delete allowed · no reminders]
```

## AI assistant of the real pet — one question (M6-A01, 2026-12-25)

```mermaid
flowchart TD
  Q[parent: POST …/assistant/messages] --> G{switches on · subscription · own consent?}
  G -- no --> R[403, nothing stored]
  G -- yes --> E{emergency word?<br/>fixed rule sl / en / de}
  E -- yes --> F[fixed answer »call a vet now« + the pet's vet<br/>no AI · not counted]
  F -->|parent: not an emergency| L
  E -- no --> L{answer open? month used up?}
  L -- yes --> R2[422]
  L -- no --> J[AnswerRealPetQuestion<br/>re-check · own budget]
  J --> AI[text model: pet record + last exchanges + question<br/>e-mails and phones removed]
  AI --> V{valid JSON?}
  V -- no / error / 5 min --> X[failed · given back only if the call was not paid]
  V -- medicine advice --> M[replaced: only a vet, at least today]
  V -- ok --> OK[answered + urgency]
```
