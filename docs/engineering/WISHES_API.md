# Wishes (»Želje«) — API contract (M6-W01 / W02 / W03 / W04 / W05)

> Contract agreed before building (orchestrator, 2026-10-27) so backend and app work in parallel.
> Product rules: `docs/product/SHOP_SPEC.md` (S1–S12). David's answers 2026-10-27: **two toys per species**, **treats max 2 per day**, **buying from a wish assigns the item to that wish's pet automatically** (a purchase without a wish: the parent picks the pet first), **no feature switch — live for everyone at once** (buying works only once the store products exist; until then the app says the purchase isn't available yet).
> **M6-W03 (David 2026-11-03, »popolno funkcionalno«): designs + AI content of the items** — every durable item comes in 3 designs per species (the child picks one, the parent buys exactly that one), every design has a catalogue picture, and an owned item gets its own AI picture + clip of the pet with it (§8). `media_ready` is real since then.

## 1. Catalogue

Server-side catalogue `shop_items` (seeded by a migration, not editable in the app). One row per `key`; `variant` depends on the pet's species.

| key | kind | dog variant | cat variant | store product |
|---|---|---|---|---|
| `bed` | durable | `dog_bed` | `cat_basket` | `petprep_wish_bed` (5,99 €) |
| `bowls` | durable | `dog_bowls` | `cat_bowls` | `petprep_wish_bowls` (5,99 €) |
| `toy_1` | durable | `dog_rope` (rope tug toy) | `cat_mouse` (plush mouse) | `petprep_wish_toy_1` (5,99 €) |
| `toy_2` | durable | `dog_squeaky` (squeaky toy) | `cat_feather` (feather wand) | `petprep_wish_toy_2` (5,99 €) |
| `collar` (M6-W06, David 2026-12-06) | durable | `dog_collar` | `cat_collar` | `petprep_wish_collar` (5,99 €) |
| `treats` | consumable, 10 per pack | `dog_treats` | `cat_treats` | `petprep_wish_treats_10` (2,99 €) |
| `welcome_bundle` | bundle = bed + bowls + toy_1 | — | — | `petprep_wish_bundle_welcome` (15,99 €) |

- Product ids are species-neutral (one store product per key). Config: `services.revenuecat.wish_products` (product id → key).
- **Designs (M6-W03, `backend/config/shop_designs.php`, read only through `App\Services\Shop\ItemDesigns`):** 3 per durable item and species (24 in all), stable keys, EN + SL names, one precise visual description used in every prompt (the catalogue picture and the pet-with-item picture show the same object). The FIRST design is the default. Treats have no designs (one pack). Keys never change or get reused.

| item | dog designs | cat designs |
|---|---|---|
| `bed` | `dog_bed_round_grey` Okrogla siva postelja / Round grey bed · `dog_bed_navy_bolster` Modra blazina / Navy cushion bed · `dog_bed_wicker_checked` Pletena košara / Wicker basket | `cat_basket_wicker_cream` Pletena košara / Wicker basket · `cat_bed_grey_cave` Siva hiška / Grey cat cave · `cat_bed_pink_plush` Rožnata plišasta postelja / Pink plush bed |
| `bowls` | `dog_bowls_steel_stand` Kovinski skledi / Steel bowls · `dog_bowls_blue_ceramic` Modri keramični skledi / Blue ceramic bowls · `dog_bowls_bamboo_stand` Skledi v leseni stojali / Bowls in a wooden stand | `cat_bowls_white_gold` Bela skledi / White bowls · `cat_bowls_steel_wood` Skledi v leseni stojali / Bowls in a wooden stand · `cat_bowls_teal_fish` Turkizni skledi z ribico / Teal fish bowls |
| `toy_1` | `dog_rope_red_white` Rdeče-bela vrv / Red and white rope · `dog_rope_blue_ring` Modri obroč iz vrvi / Blue rope ring · `dog_rope_rainbow` Mavrična vrv / Rainbow rope | `cat_mouse_grey_plush` Siva plišasta miška / Grey plush mouse · `cat_mouse_red_felt` Rdeča miška iz filca / Red felt mouse · `cat_mouse_white_knit` Bela pletena miška / White knitted mouse |
| `toy_2` | `dog_squeaky_duck` Rumena raca / Yellow duck · `dog_squeaky_bone` Plišasta kost / Plush bone · `dog_squeaky_ball` Zelena piskajoča žoga / Green squeaky ball | `cat_wand_rainbow_feathers` Palica z mavričnimi peresi / Rainbow feather wand · `cat_wand_pink_bell` Palica z rožnatimi peresi in zvončkom / Pink feather wand with a bell · `cat_wand_peacock` Palica s pavjim peresom / Peacock feather wand |
| `collar` (M6-W06) | `dog_collar_red_nylon` Rdeča ovratnica / Red collar · `dog_collar_brown_leather` Rjava usnjena ovratnica / Brown leather collar · `dog_collar_blue_paws` Modra ovratnica s tačkami / Blue paw-print collar | `cat_collar_red_bell` Rdeča ovratnica z zvončkom / Red collar with a bell · `cat_collar_pink_bow` Rožnata ovratnica s pentljo / Pink collar with a bow · `cat_collar_green_tag` Zelena ovratnica z ribico / Green collar with a fish tag |
- `welcome_bundle` is **never** in the child catalogue (S12). It is offered to the parent only for a pet that owns none of bed / bowls / toy_1.
- Display names, descriptions and pictures live in the app (names i18n `wishes:items.<variant>`; »what you get« descriptions `wishes:about.<variant>.parent|child`, the bundle `wishes:about.dog_bundle|cat_bundle.parent` — SHOP_SPEC S15, David 2026-11-27); the server sends keys only.

## 2. Rules (server enforces)

- Who may wish: a child caretaker of an **active** pet (free plan or challenge). Not when the pet is game over, deleted, or the challenge is `payment_required`. Hard-stop / illness do **not** block wishing (it is not a care action).
- **Max 3 open wishes per child** (all their pets together) — S9.
- No second open wish for the same pet + key.
- A durable item the pet already owns cannot be wished (`already_owned`).
- Treats can be wished only while the pet has **≤ 2 treats left** (`treats_still_left`).
- **Designs (M6-W03):** a wish for an item with designs names one of its designs for the pet's species; **no design → the item's first design** (app builds without the picker — QA #655 m2); an unknown design (or any design on a treats wish) → 422 `invalid_design`. A purchase from a wish gets the wish's design; a surprise purchase the parent's `design`; the welcome bundle (S12) one design per item (`designs`): the parent's valid pick wins for every bundle item, also the wished one; without a valid pick (missing, unknown, another item's or the other species' design) the wished item keeps the wish's design (David 2026-11-19, »Starš lahko spremeni«). **A paid purchase is never refused over a design** (QA #655 m1): a missing or unknown design → the item's first design. Items owned before designs existed have the first design of their item (migration backfill — e.g. the bed bought on production at the end of October).
- After »Ne zdaj« (`declined`) the same child may wish the same key for the same pet again **7 days** after the decline (`declined_recently`, `retry_at`).
- A wish is `open` → `bought` (parent bought, item assigned to the wish's pet) | `declined` | `cancelled` (pet deleted / game over / the pet got the item another way, e.g. bundle or a surprise purchase).
- Treats: child gives max **2 per day** (family's local day). Treats never change needs, Care Score, certificate (S1); they only play the treat clip. **A treat is never given without its clip (David 2026-11-15, SHOP_SPEC S14, the general media rule in PRODUCT_SPEC §10):** the clip is queued when the pack is redeemed (§8); until the clip of the pet's current picture is stored (quality check + compression passed) the give is refused **422 `media_not_ready`** and nothing is used up, and the child state says `wishes.treats.ready: false` (»Priboljški se še pripravljajo«). Waiting for the AI budget, a failed generation and an exhausted recovery all stay locked — the bought treats stay on the pet.
- **No refunds on game over / pet deletion** (S11): the credit stays used. A store refund (RevenueCat CANCELLATION / REFUND) revokes the credit and removes the item from the pet (treats: the unused treats of that pack).

## 3. Child endpoints (token ability `child`)

### `GET /api/child/wishes`
```json
{
  "pet_id": 12,
  "species": "dog",
  "open_count": 1,
  "open_limit": 3,
  "items": [
    { "key": "bed", "kind": "durable", "variant": "dog_bed",
      "designs": [
        { "key": "dog_bed_round_grey", "name": "Okrogla siva postelja", "image": "https://api.petprep.si/api/media/items/5?expires=…&v=…&signature=…" },
        { "key": "dog_bed_navy_bolster", "name": "Modra blazina", "image": null },
        { "key": "dog_bed_wicker_checked", "name": "Pletena košara", "image": "https://api.petprep.si/api/media/items/7?…" }
      ],
      "design": null, "status": "available" },
    { "key": "bowls", "kind": "durable", "variant": "dog_bowls", "designs": [ … ],
      "design": "dog_bowls_blue_ceramic",
      "status": "requested", "wish_id": 31, "requested_at": "2026-10-27T08:00:00Z" },
    { "key": "toy_1", "kind": "durable", "variant": "dog_rope", "designs": [ … ], "design": null,
      "status": "declined_recently", "retry_at": "2026-11-03T08:00:00Z" },
    { "key": "toy_2", "kind": "durable", "variant": "dog_squeaky", "designs": [ … ],
      "design": "dog_squeaky_duck", "status": "owned", "media_ready": false },
    { "key": "treats", "kind": "consumable", "variant": "dog_treats", "designs": [], "design": null,
      "status": "available", "treats_left": 0 }
  ]
}
```
`status` ∈ `available` | `requested` | `declined_recently` | `owned` (durable only; treats always carry `treats_left` instead).
**M6-W03:** every row has `designs` (`key`, `name` in the request language — `Accept-Language` en | sl —, `image` = signed URL of the design's catalogue picture or **null while it is not made yet**: show the design without a picture, never block wishing; treats: `[]`) and `design` (the owned design for `owned`, the wished design for `requested`, else null). `media_ready` (owned rows; treats while the pet has a pack) is real: §8. Top level also always has `"can_wish": true | false` and `"blocked_reason": "game_over" | "pet_not_started" | "payment_required" | null` (null while the child can wish; always present since QA #417; still 200, items listed so the child sees what the pet has). `pet_not_started` = the pet is not born yet or this child has not signed their contract. `open_count` here = the **child's** open wishes (all pets) — the number the limit of 3 counts. 404 `no_pet` when the child has no pet.

### `POST /api/child/wishes` `{ "item_key": "bed", "design": "dog_bed_round_grey" }`
- `design` (M6-W03): required for an item with designs (one of its `designs[].key` for the pet's species), absent / null for treats.
- 201 `{ "wish": { "id", "item_key", "design", "status": "open", "created_at" }, "open_count": 2 }` — and a push to the parents (§6).
- 422 `reason` ∈ `wish_limit_reached`, `already_requested`, `already_owned`, `declined_recently` (+ `retry_at`), `treats_still_left`, `unknown_item`, `bundle_not_wishable`, `invalid_design` (M6-W03: a design that does not exist for this item and species, or a design for treats; a missing design is NOT an error — the first design).
- 423 `reason` ∈ `game_over` (also an inactive pet), `pet_not_started` (unborn / this child's contract not signed — QA #417), `payment_required`.
- Throttle: the existing `child-actions` limiter.

### `POST /api/child/pet/treat`
- 200 `{ "status": "accepted", "treats_left": 7, "given_today": 1, "daily_limit": 2, "media": {…}|null, "state": {…} }` — `media` (M6-W03) = the treat content of the pet's current picture: `{ "image", "video", "video_seconds", "loop": false, "video_url", "url" }` (the `media.items.treats` entry of §8 plus `video_url` = `video` and `url` = `video` ?? `image` — what the M6-W04 app reads); null for a pet without AI media (a treat is never accepted while the clip is being made — 422 `media_not_ready` below) → the app shows the drawing.
- 422 `no_treats`, **`media_not_ready`** (David 2026-11-15: the treat clip is not there yet — `next_at` null, nothing used up, `state.wishes.treats.ready` false; checked right after `no_treats`, before the daily limit and sleep), `treat_limit_today` (+ `next_at` = next local midnight), `pet_sleeping` (same sleep rule as play; `next_at` = wake time); refusals also carry `treats_left`, `given_today`, `daily_limit`, `state`.
- **Older app builds** (before 2026-11-15) do not know `media_not_ready`: they show their generic »Ni uspelo. Poskusi znova.« toast, take the refusal's `state` (the counter stays) and keep the button on — nothing is used up, nothing crashes.
- 423 as other child actions (hard-stop, illness, game over, contract, payment) — `{reason, locked_until, state}`.

### Child pet state (`GET /api/child/pet`, `ChildPetStateResource`)
New block:
```json
"wishes": {
  "open_count": 1,
  "items": [ { "key": "bed", "variant": "dog_bed", "design": "dog_bed_round_grey", "media_ready": false } ],
  "treats": { "left": 8, "given_today": 0, "daily_limit": 2, "ready": true }
}
```
`items` = durable items the pet owns (not revoked), with `design` (M6-W03) and the real `media_ready` (§8). **`open_count` here = open wishes for this pet (all children)** — the same number in HTTP and in `PetUpdated` broadcasts (QA #417 m9); the per-child count for the limit is on `GET /api/child/wishes`. Old apps ignore the block. **`treats.ready`** (David 2026-11-15): false while the pet has a treats pack whose clip for the current picture is not stored yet — the app shows »Priboljšek« disabled (»Priboljški se še pripravljajo«) and `POST /api/child/pet/treat` answers 422 `media_not_ready`; true once the clip is there, for a pet without AI media and while the pet has no pack. The same value is the treats row's `media_ready` in `GET /api/child/wishes` and the parent's `pets[].items`. Apps that do not know the field treat it as true.

## 4. Parent endpoints (token ability `parent`)

### `GET /api/parent/wishes`
```json
{
  "open_count": 2,
  "wishes": [
    { "id": 31, "pet_id": 12, "pet_name": "Suki", "species": "dog",
      "child_id": 7, "child_name": "Ana",
      "item_key": "bowls", "variant": "dog_bowls", "design": "dog_bowls_blue_ceramic", "product_id": "petprep_wish_bowls",
      "status": "open", "created_at": "2026-10-27T08:00:00Z",
      "bundle_product_id": "petprep_wish_bundle_welcome" }
  ],
  "pets": [
    { "pet_id": 12, "pet_name": "Suki", "species": "dog",
      "bundle_eligible": true, "bundle_product_id": "petprep_wish_bundle_welcome",
      "items": [
        { "key": "bed", "variant": "dog_bed", "product_id": "petprep_wish_bed",
          "designs": [ { "key": "dog_bed_round_grey", "name": "Round grey bed", "image": "https://…/api/media/items/5?…" }, … ],
          "design": null, "owned": false, "media_ready": false },
        { "key": "treats", "variant": "dog_treats", "product_id": "petprep_wish_treats_10", "designs": [], "design": null, "treats_left": 0 }
      ] }
  ],
  "unassigned_credits": [ { "product_id": "petprep_wish_bed", "item_key": "bed", "count": 1 } ]
}
```
- `wishes`: open wishes only, newest first. `bundle_product_id` is set when the wish is for bed / bowls / toy_1 and that pet is `bundle_eligible`. `design` (M6-W03) = the design the child picked (null for treats and for wishes from before designs) — the parent buys exactly that one.
- `pets[].items` (also the surprise-purchase list and the redeem answer, M6-W03): every row has `designs` (as in the child catalogue — the parent picks one for a surprise purchase) and `design` (the owned design, else null); owned rows carry the real `media_ready` (§8); a treats row carries `media_ready` only while the pet has a pack.
- `pets`: every active pet of the family that can receive items (not game over / deleted / unborn / `payment_required`), for the surprise purchase. `bundle_product_id` = the bundle's store id while the pet is `bundle_eligible`, else null.
- `unassigned_credits`: purchases (per product, with its `item_key`) the server has but that are not on a pet yet (e.g. the app closed after paying) — the app offers »Komu?« for them.
- `pet_name` may be null (unnamed pet) → app shows species + breed as everywhere else.

### `POST /api/parent/wishes/{wish}/decline`
200 `{ "wish": { "id", "status": "declined" }, "open_count": 1 }`. 404 for another family's wish; 422 `wish_not_open`.

### `POST /api/parent/pets/{pet}/items/redeem` `{ "product_id": "petprep_wish_bed", "wish_id": 31 }`
M6-W03 designs: with `wish_id` the item gets the wish's design (a different `design` is ignored); without a wish optional `"design": "dog_bed_navy_bolster"`; the bundle optional `"designs": { "bed": "…", "bowls": "…", "toy_1": "…" }` — since David 2026-11-19 the parent's valid pick wins for every bundle item, also the wished one (the app preselects the wish's look); without a valid pick the wished item keeps the wish's design. A missing or unknown design → the item's first design — redeem never answers 422 over a design (QA #655 m1: a paid purchase is never refused over a cosmetic choice). The item's AI content is queued at once (§8).
Call right after a successful store purchase (like `challenge/activate`). Uses the family's unused wish credit of that `product_id` whose store `transaction_id` equals the `Idempotency-Key` when there is one, else the **oldest unused** one.
- 200 `{ "status": "assigned" | "already_assigned", "items": [ … pet's items like in `pets[].items` … ], "open_count": 1 }`. `wish_id` (optional) must be an open wish of this pet whose key the product covers → it becomes `bought`; any other open wish of this pet for a key the purchase covers becomes `cancelled`.
- 409 `no_credit` — the purchase hasn't reached the server yet; retry (app: 3× with backoff, then »Nakup je zabeležen, stvar bo kmalu dodana« and the credit shows in `unassigned_credits`).
- 422 `already_owned` (durable the pet already has — the credit stays unused for another pet), `bundle_not_eligible`, `unknown_product`, `pet_not_active`, `wish_mismatch`.
- 404 `pet_not_found`.
- Idempotency: the app sends `Idempotency-Key: <store transaction id>` when it has one; a repeat with the same key for the **same pet** returns `already_assigned` with that pet's items; the same key for **another pet** → 422 `wish_mismatch` (never the other pet's items).
- `pet_not_active` also for an unborn pet (QA #417).

### Parent dashboard (`GET /api/parent/dashboard`)
New top-level field `"wishes_open_count": 2` (all children, all pets of the family).

## 5. RevenueCat webhook (W02)

- `INITIAL_PURCHASE` / `NON_RENEWING_PURCHASE` of a `wish_products` id → one `wish_credits` row for the family (same ledger `purchase_events`, new outcome stays `granted`). No auto-assignment by the webhook (the app redeems with the wish). The same store `transaction_id` resent under a new event id → no second credit (`recorded`; partial unique index on unrevoked `transaction_id`; the webhook also refuses it when the earlier credit was refunded — security review 2026-12-19). Same for chapter credits.
- A product mapped to an item key that has no `shop_items` row (config typo) counts as unknown → `unknown_product` + error log (never a 500, so RevenueCat does not retry forever); redeem → 422 `unknown_product`.
- `CANCELLATION` (no expiration) / `REFUND` → the credit is revoked; if assigned, the pet's item (or the pack's unused treats) is removed; an open wish is not re-opened.
- `TRANSFER` → unassigned wish credits move like challenge credits.
- SANDBOX follows `services.revenuecat.accept_sandbox`.

## 6. Push

- Child wishes → push to every parent of the family who has the app (`PushCopy`, parent register formal): title = pet name when set, else »PetPrep«; body SL »Vaš otrok si želi {item_acc}.«, EN »Your child is wishing for {item}.« (never the child's or pet's name in the body). Data `{ "type": "wish_created", "pet_id": 12, "wish_id": 31 }` → app opens the parent wishes list. Held over quiet hours like other parent pushes. Max one wish push per child per 10 minutes, and while one of the child's wish pushes is still held over quiet hours no second one is created (the end of quiet hours releases at most one); the rest just land on the list. Dropped at delivery when the wish is no longer open.
- **Item ready (M6-W03, `PushType::ItemReady`, type `item_ready`):** to the pet's **caretaker children** once per (pet, item, design) when its content is there (or will not come — the item is then shown without it): title = the pet's name when set, else »PetPrep«; body = one whole sentence per item variant, no names (SL »Nova postelja je tu. Pridi pogledat!«, »Novi skledi sta tu. …«, »Priboljški so tu. …«; EN »The new bed is here. Come and see!«). Data `{ "type": "item_ready", "pet_id": 12 }` only. Held over quiet hours, dropped while the pet is locked; child pushes go to the device that opened this pet last (2026-11-02 rule). A new life stage refreshes the content without a second push. The app (2026-11-03) opens the child's pet screen and refetches the pet state + catalogue; not urgent.

## 7. Data, privacy, admin

- Tables: `shop_items` (key, kind, pack_size, dog_variant, cat_variant, product_id, sort), `pet_wishes` (pet_id, child_user_id, item_key, status, decided_by_user_id, decided_at, timestamps), `wish_credits` (like `challenge_credits`: family, purchase_event, product_id, store, environment, transaction_id, purchased_at, pet_id, assigned_at, assigned_via, revoked_at, revoke_reason, revoke_event_id, transferred_*), `pet_items` (pet_id, item_key, variant, wish_credit_id, quantity_total, quantity_left, acquired_at, revoked_at), `pet_treat_events` (pet_id, child_user_id, pet_item_id, given_at, local_date).
- A wish stores only ids (child, pet, item) — no new personal data. Included in the GDPR family export; deleted with the pet / family (cascade). Wish credits survive a pet deletion with `pet_id` null (used), like challenge credits.
- `/admin`: read-only Wish credits resource + wishes / items on the Pet view. M6-W03: »AI media → Item media« (every catalogue picture and content row, Regenerate) and Pet → »Item media« (the pet's / its look's rows, Regenerate, »Generate missing«) — superadmin, never needed.
- M6-W03: `pet_wishes.design`, `pet_items.design` (in the GDPR export); `item_media` (content rows: catalogue / look / own-pet; own-pet rows + files go with the pet, look rows and catalogue pictures hold no personal data); `item_media_notices` (one row per pet + item + design + stage that was announced).

## 8. Item content (M6-W03, SHOP_SPEC §5)

**What is made** (all through `FalGateway` → `AiSpendGuard`, ledger purpose `item_media`, production budget; `Media\ItemMediaService`, table `item_media`):
- one **catalogue picture** per design (the object alone, square, soft neutral background — Nano Banana Pro text-to-image, ~0,15 $): 24 × 0,15 $ = **3,60 $ once**, made by the scheduled `media:item-media` (every 10 min) right after deploy;
- per owned item and the pet's **current picture** (its reference image of the life stage): a **key image** (Nano Banana Pro Edit of that picture with the animal and the object; the design's catalogue picture is sent as the 2nd reference image so both show the same object, ~0,15 $) and a **clip** (Kling 3.0 Pro, 3 s, start frame = the key image only, ~0,34 $) → **~0,49 $ per item, design and look + stage**. Bed: sleeping on it (loop); bowls: eating (once) **and drinking** (once — a second clip from the same key image, below); toys: playing (loop); treats: eating a treat (once) — **one** generation per look + stage, never per treat.
- **Bowls drinking clip (David 2026-11-20, »1+A se strinjam«):** feed plays the eating clip, water plays a second Kling 3 s clip (kind `drink_clip`) made from the SAME bowls key image (both bowls are in it — no new key image): the animal drinking from the water bowl, calm, in the same spot. **+~0,34 $ per bowls design and look + stage** (bowls ≈ 0,83 $ instead of 0,49 $), shared like all item content (0 $ for every later buyer of the same look). Queued with the other bowls content (redeem, new stage, `media:item-media` — also for pets that already own bowls, through the existing scheduled pass: one drinking clip per (look, bowls design, stage) / own pet that owns bowls today, each guarded by the AI budget). Same check (item clip rubric, judged on drinking), same 3 tries; given up → no drinking clip (no admin step). **Since 2026-11-20 (production: every drinking clip failed — the key image showed the dog eating, its water bowl without visible water) the bowls key image is a neutral pose** — the animal at the bowls, head lowered toward them (above or just behind them — since 2026-12-25), mouth closed, kibble and clear water visible — and both clips start from it (eating: into the bowl with kibble; drinking: into the bowl with clear water, never the food bowl); the check accepts the start pose in the first frame and fails only for the wrong action. **Bed and bowls are sized for the animal's current stage** (a puppy's for the puppy as shown, the breed's adult size class only for adult / senior). After deploy every pre-fix bowls key image that had a given-up clip, no stored drinking clip, or was given up itself gets one fresh key image + both clips automatically — at once for a pet that owns the bowls (≈ 3.3 $ for today's 4 at one try each, ≤ ≈ 10 $ with every retry), for a look / design nobody owns only when someone buys it (0 $ until then); bed key images only when their clip was given up on the size at a puppy / young stage and an owner of that design shows it (migration `2027_04_29_120000_…`, at most 20 key images; never one an admin approved).
- **Shared:** a pet of a shared look (breed + colour / free pool) shows the look's content of (design, stage) — made by the first buyer, **0 $** for every later buyer of the same design. A pet with its own media (unique DNA) gets its own. A new life stage (new reference image) → new content for the new stage (shared again); the old one is not shown any more. The pet's state media set is never touched (S8); items never touch game rules (S1).

**`media.items`** (PetMediaPayload — child state `pet.media`, parent dashboard, every `PetUpdated` broadcast): an object keyed by `bed` | `bowls` | `toy_1` | `toy_2` | `collar` | `treats` (`collar` since M6-W06: looped, the app shows it instead of the IDLE scene — `itemMedia.ts#sceneItemKey`; its key image / clip are judged »worn« — on the neck, not on the floor — by the realism check), an entry ONLY while that item is owned (treats: an unrevoked pack) AND its content for the current picture is shown:
```json
"items": {
  "bed": {
    "image": "https://api.petprep.si/api/media/items/41?pet=12&expires=1762170000&v=3f2a9c1d0b&signature=…",
    "video": "https://api.petprep.si/api/media/items/42?pet=12&expires=1762170000&v=8e71b04c2a&signature=…",
    "video_seconds": 3,
    "loop": true
  },
  "bowls": {
    "image": "https://…/api/media/items/61?pet=12&…",
    "video": "https://…/api/media/items/62?pet=12&…",
    "video_seconds": 3,
    "loop": false,
    "drink_video": "https://…/api/media/items/63?pet=12&…",
    "drink_video_seconds": 3
  },
  "treats": { "image": "https://…/api/media/items/57?pet=12&…", "video": null, "video_seconds": null, "loop": false }
}
```
`image` = the pet with its item, `video` = the clip (null when only the picture could be made; bowls: the EATING clip, played after an accepted feed), `loop` = true for bed / toys, false for bowls / treats. **Bowls only** (David 2026-11-20): `drink_video` (signed URL | null) = the DRINKING clip, played once after an accepted water; `drink_video_seconds` (number | null) its length — both null until the drinking clip is stored and passed its check, or when it gave up (the app then plays nothing extra on water). Other items have no such keys. The drinking clip never changes `media_ready`. Signed URLs of our files (`GET /api/media/items/{id}`, `signed:relative`, expire with `expires_at`) — never fal URLs. Always an object (`{}` when empty).

**`media_ready`** (child catalogue, child state `wishes.items`, parent `pets[].items`, redeem `items`): **true** when the item's content for the current picture is shown, when the pet gets no AI media (AI off, media disabled, its own picture given up — no content ever, the app keeps its drawn stage), or when the automatic recovery gave up (a DURABLE item is shown without its content); **false** while it is made or waits for the AI budget (»Na poti …«). **Treats (David 2026-11-15, `ItemMediaService::ACTION_ITEMS`):** their `media_ready` / `treats.ready` is the gate of the »Priboljšek« action (`ItemMediaService::actionReady()`), so a given-up treat chain stays **false** (locked) instead of falling back — true only with the clip, for a pet without AI media, or while the clip profile is switched off (the picture alone).

**Self-healing** (like the activity clips, PR #547; never an admin step): failures with `http_error` / `invalid_response` / `generation_failed` are retried ≥ 30 min later, at most 2 per failure chain; fal's `no_media_generated` is never sent identically again (the next prompt variant; none left → given up); `timed_out` → given up (a late result is still stored); over the budget / fal balance → waits (not counted) and continues once the budget allows. Given up → a durable item is shown without that content (`media_ready` true) + one Discord alert per run (item, breed, pet number, reason, link to the row; no names — ARCHITECTURE, `item_media`). **A failed quality check after its last try (David 2026-11-19):** a durable item (bed, bowls, toys) is given up at once, not after 30 min — a failed clip leaves the last passed key image as `image` with `video` null, a failed key image leaves the item without content; one counting Discord alert per 15 min. **Treats stay locked** when given up (no `item_ready` push, no notice): the alert then adds »N of them belong to treats«, and a later round or the admin's Regenerate / »Approve anyway« (Shop → Item media) unlocks them; a new life stage starts a new automatic chain by itself, and so does **a new treats purchase** (QA #1139 M1: redeem → `QueuePetItemMedia` with the bought keys → `ItemMediaService::reopenGivenUp()`, one fresh chain per purchase — also for another family of the same shared look; if it gives up again the alert is sent again). **Later rounds (M6-W07, David 2026-12-24):** given-up pet content (treats included) gets a fresh chain 1 and 3 days later by itself, within a daily cost cap (`AI_ITEM_HEAL_DAILY_USD`, default 5 $); a clip that failed its check gets a new key image first. No API change: `media_ready` / `item_media_ready` as after a Regenerate. **Watchdog (QA #1139 M2):** once a day `media:item-media` posts the COUNT of active pets with treats left whose treats have been not ready for more than 2 h (`media.item_media.watchdog_hours`) — whatever the cause: waiting for the AI budget (never given up), a give-up alert that never reached Discord, a pet picture that never came. Counts only. A pet whose packs are all used up gets no treat content made (not at a new stage either) until treats are bought again. Treat rows given up before 2026-11-15 that an active pet with treats left needs get one fresh automatic round (migration `2027_04_07_130000_reopen_given_up_treat_content`). Lost webhooks are polled at fal (free) after 10 min, given up after 2 h. Our own failed download / store (fal URL still valid) is retried from that URL by the hourly sweep up to 3 rounds (free) before the row fails and is regenerated (QA #655 m5); an expired fal URL (4xx) fails at once. A switched-off clip profile → no clip, the key image alone is shown (fallback, `media_ready` true — QA #655 m4); AI / the item image profile off → content already made stays shown, else no content (`no_media`).

**Events:** `PetUpdated` type **`item_media_ready`** once per pet when one of its items gets its content (or falls back) — after commit — and again when an already announced stage changes its outcome (fallback / no media → content after a later Regenerate / Generate missing; QA #655 m3; no second push), and when the bowls' drinking clip is stored (David 2026-11-20 — the app refetches; no push); `item_acquired` (redeem) as before. Push `item_ready` §6.

**Catalogue picture URLs** carry no `pet`: a product picture with no child data — served on the signature alone (also to a signed-in app). Pet content URLs carry the pet; a request with a token must be allowed to listen to that pet (like every pet media URL).

## 9. M6-W03 app side (2026-11-03)

- **Item media** — every `PetMediaPayload` may carry `items.{bed|bowls|toy_1|toy_2|collar|treats} = {image, video, video_seconds, loop}` (bowls also `drink_video`, `drink_video_seconds` — §8, David 2026-11-20) (only when owned and ready for the pet's current stage). The app reads it in `modules/petMedia/petMedia.ts#readItemMedia` and shows it per `modules/petMedia/itemMedia.ts`: bed → sleeping scene, toy → playing scene (one toy per play session, alternating), bowls → once after an accepted feed (the eating clip `video`) / water (the drinking clip `drink_video`, David 2026-11-20 option A — `drink_video` / `drink_video_seconds` read defensively; missing / null → water plays nothing item-specific, never the eating clip), treats → once after »Priboljšek«. Picture mode → the image (feed and water). Missing → the normal scene. **Album (2026-11-04, `modules/petMedia/album.ts`, child »Moj kuža« + parent »Posnetki«):** the »Spi« tile shows the bed with the same pick as the live sleeping scene (`sceneItemFor`; clip with the bed image as poster, picture mode / no clip → image), and every owned item gets its own tile after the states (`itemPick`; bed only when »Spi« does not carry it; order bed, bowls, toy_1, toy_2, treats; labels `pet:album.items.*`). No key → no tile.
- **`media_ready`** on catalogue / parent rows drives »Na poti …« → »Že ima« (unchanged); `PetUpdated` `item_media_ready` refetches `GET /api/child/wishes` and `GET /api/parent/wishes` as well as the pet state. **Since 2026-11-27 (app only, no API change):** the child's pet screen shows »Darilo je na poti: <stvar>. Lahko traja nekaj minut.« (several things: »Darila so na poti …«) while any `state.wishes.items[].media_ready` is false (`giftsOnTheWay()` + `giftNote.ts`, top-stack note `gift-on-the-way`, never over a lock), and the parent's answer after a redeem is `wishes:parent.result.assignedOnTheWay` when the returned `items` hold an owned item with `media_ready` false or preparing treats (`anyOnTheWay()`).
- **Treat answer `media`**: the app reads `items.treats.video` first (older shapes `video_url` / `url` / `current_video_url` / `videos.treat` still work) — but prefers the pet state's own `media.items.treats`.
- **Designs (David 2026-11-03)**: rows gain `designs: [{key, name, image|null}]` (treats `[]`), owned rows and wish rows `design`. Child wish body `{item_key, design}` (design only when the item has designs; a missing design = the first one on the server; 422 `invalid_design` (unknown design) → the app asks to pick again). Redeem body adds **`design`** (one item: the wish's design, or the parent's pick for a surprise / »Komu?«) or, for the welcome bundle, **`designs: {bed, bowls, toy_1}`** (all three in the picker since David 2026-11-19 — each preselected with the look the pet's open wish for it asks for, else the first design; the parent may change any) — confirmed by the backend (`RedeemItemRequest`, WishCreditService::redeem). A server without designs sends none → the app behaves as before.
- **Treats preparing (David 2026-11-15, the general media rule):** `ChildPetView.wishes.treats.ready` (`readChildWishesState`; absent → true) → `treatsPreparing()` → the HUD's `TreatChip` is shown but disabled with the hint / stack note »Priboljški se še pripravljajo — to lahko traja nekaj minut« (EN »The treats are still getting ready — this can take a few minutes«; `wishes:child.treat.preparing`, the same pattern as the school chip; no word about pictures or videos). It turns on with the refetched state (`PetUpdated` `item_media_ready`, the `item_ready` push, polling). A 422 `media_not_ready` (state not refreshed yet) shows the same text through `treatErrorText` and takes the refusal's `state`. The child catalogue row and the parent's surprise list say the same under »Še N priboljškov« (`preparing` on the treats row = `treats_left > 0` and `media_ready === false`; `wishes:parent.treatsPreparing`).
