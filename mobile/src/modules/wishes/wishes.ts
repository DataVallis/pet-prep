/**
 * »Želje« / Wishes (M6-W04 child, M6-W05 parent) — pure rules and readers, unit-tested in
 * `__tests__/wishes.test.ts`. API contract: `docs/engineering/WISHES_API.md`; product rules:
 * `docs/product/SHOP_SPEC.md` (S1–S12).
 *
 * - The server decides what may be wished / bought; the app only maps its answers to what a
 *   row shows. Never a price on the child side (S4/S5) — prices come only from the store
 *   (RevenueCat product `priceString`) and only in the parent app.
 * - Old servers: no `wishes` block in the child state, no `wishes_open_count` on the
 *   dashboard, 404 on the wish routes → the feature is hidden (`null` everywhere here).
 * - Display names live in the app (`wishes:items.<variant>`); `WishIcon` draws the generic item.
 *   M6-W03 designs: the server sends each item's designs (`key`, localized `name`, product
 *   picture `image`) — the picture of a design comes from there (missing → placeholder card).
 */

import { ApiError, type ChildPetState, type ChildWishesResponse } from '@/api/client';

// ──────────────────────────────────────────────────────────────
//  Catalogue
// ──────────────────────────────────────────────────────────────

export type WishItemKey = 'bed' | 'bowls' | 'toy_1' | 'toy_2' | 'collar' | 'treats';
export type ShopKey = WishItemKey | 'welcome_bundle';

export const WISH_ITEM_KEYS: readonly WishItemKey[] = ['bed', 'bowls', 'toy_1', 'toy_2', 'collar', 'treats'];

/** Store product per catalogue key (species-neutral, WISHES_API §1). */
export const WISH_PRODUCT_IDS: Readonly<Record<ShopKey, string>> = {
  bed: 'petprep_wish_bed',
  bowls: 'petprep_wish_bowls',
  toy_1: 'petprep_wish_toy_1',
  toy_2: 'petprep_wish_toy_2',
  collar: 'petprep_wish_collar',
  treats: 'petprep_wish_treats_10',
  welcome_bundle: 'petprep_wish_bundle_welcome',
};

/** The bundle »Dobrodošlica« = bed + bowls + toy_1 (S12). */
export const BUNDLE_KEYS: readonly WishItemKey[] = ['bed', 'bowls', 'toy_1'];

/** Variants the app has a name / picture for (WISHES_API §1). */
export const KNOWN_VARIANTS = [
  'dog_bed',
  'cat_basket',
  'dog_bowls',
  'cat_bowls',
  'dog_rope',
  'cat_mouse',
  'dog_squeaky',
  'cat_feather',
  'dog_collar',
  'cat_collar',
  'dog_treats',
  'cat_treats',
] as const;
export type WishVariant = (typeof KNOWN_VARIANTS)[number];

const VARIANTS: Readonly<Record<WishItemKey, { dog: WishVariant; cat: WishVariant }>> = {
  bed: { dog: 'dog_bed', cat: 'cat_basket' },
  bowls: { dog: 'dog_bowls', cat: 'cat_bowls' },
  toy_1: { dog: 'dog_rope', cat: 'cat_mouse' },
  toy_2: { dog: 'dog_squeaky', cat: 'cat_feather' },
  collar: { dog: 'dog_collar', cat: 'cat_collar' },
  treats: { dog: 'dog_treats', cat: 'cat_treats' },
};

export function isWishItemKey(value: unknown): value is WishItemKey {
  return typeof value === 'string' && (WISH_ITEM_KEYS as readonly string[]).includes(value);
}

export function isShopKey(value: unknown): value is ShopKey {
  return value === 'welcome_bundle' || isWishItemKey(value);
}

export function isKnownVariant(value: unknown): value is WishVariant {
  return typeof value === 'string' && (KNOWN_VARIANTS as readonly string[]).includes(value);
}

/** The variant to name / draw: the server's when the app knows it, else the key's for the species. */
export function variantFor(key: WishItemKey, variant: unknown, species: unknown): WishVariant {
  if (isKnownVariant(variant)) return variant;
  return VARIANTS[key][species === 'cat' ? 'cat' : 'dog'];
}

/** Catalogue key of a store product (null for anything else, e.g. the challenge). */
export function keyOfProduct(productId: string): ShopKey | null {
  const entry = (Object.entries(WISH_PRODUCT_IDS) as [ShopKey, string][]).find(([, id]) => id === productId);
  return entry ? entry[0] : null;
}

/** Keys a product covers (the bundle covers three). */
export function keysOfProduct(productId: string): WishItemKey[] {
  const key = keyOfProduct(productId);
  if (key === null) return [];
  return key === 'welcome_bundle' ? [...BUNDLE_KEYS] : [key];
}

// ──────────────────────────────────────────────────────────────
//  »What you get« (David 2026-11-27, tester feedback)
// ──────────────────────────────────────────────────────────────

/**
 * A short, honest description of what an item does, shown BEFORE it is asked for / bought
 * (`wishes:about.<key>.parent` | `.child`). A parent bought the cat's »Palica s perjem« thinking
 * the child would then play with the cat using it — in fact a bought item only shows up in the
 * pet's own scenes (`itemMedia.ts`): the bed while sleeping, the bowls for a moment after an
 * accepted feed / water, a toy in the `playing` scene (the pet plays with it by itself when it is
 * playful: home `playing`, cuddles, the ball / wand decks only without their phase clips), the
 * treats through »Priboljšek«. The child's own games (ball, the daily wand game with its drawn
 * feather) are the same with or without a toy. The texts say only that — nothing more.
 * The bundle has one key per species (`dog_bundle` / `cat_bundle`, parent only).
 */
export type AboutKey = WishVariant | 'dog_bundle' | 'cat_bundle';

export function aboutKey(key: ShopKey, species: unknown, variant: unknown = null): AboutKey {
  if (key === 'welcome_bundle') return species === 'cat' ? 'cat_bundle' : 'dog_bundle';
  return variantFor(key, variant, species);
}

/** The parent text (wish card, »Kupi brez prošnje«, the bundle) — never with a price in it. */
export function parentAboutKey(key: ShopKey, species: unknown, variant: unknown = null): `wishes:about.${AboutKey}.parent` {
  return `wishes:about.${aboutKey(key, species, variant)}.parent`;
}

/** The child-friendly text of a catalogue row (never a price, never the bundle). */
export function childAboutKey(variant: WishVariant): `wishes:about.${WishVariant}.child` {
  return `wishes:about.${variant}.child`;
}

/** Before it is there: a row the pet already owns (or that is on its way) needs no description. */
export function showChildAbout(state: ChildRowState): boolean {
  return state !== 'owned' && state !== 'on_the_way';
}

// ──────────────────────────────────────────────────────────────
//  Small readers
// ──────────────────────────────────────────────────────────────

type Obj = Record<string, unknown>;
const isObj = (v: unknown): v is Obj => typeof v === 'object' && v !== null && !Array.isArray(v);
const num = (v: unknown): number | null => {
  const n = typeof v === 'number' ? v : typeof v === 'string' && v !== '' ? Number(v) : Number.NaN;
  return Number.isFinite(n) ? n : null;
};
const count = (v: unknown, fallback = 0): number => {
  const n = num(v);
  return n === null ? fallback : Math.max(0, Math.round(n));
};
const str = (v: unknown): string | null => (typeof v === 'string' && v.length > 0 ? v : null);
const ms = (iso: string | null): number => {
  if (iso === null) return Number.NaN;
  return Date.parse(iso);
};

// ──────────────────────────────────────────────────────────────
//  Designs (M6-W03 scope addition, David 2026-11-03)
// ──────────────────────────────────────────────────────────────

/**
 * The server's design row (`designs[]` of every catalogue item; treats: `[]`) — the generated type
 * in `schema.ts`; `readDesigns` stays the only reader. A server without designs sends none → `[]`
 * (behaves as before).
 */
export type RawWishDesign = ChildWishesResponse['items'][number]['designs'][number];

/** One design of an item (3 beds / 3 bowl sets / 3 toys per species); `image` null → placeholder card. */
export interface WishDesign {
  key: string;
  /** Display name from the server (already localized); empty → the item's own name. */
  name: string;
  image: string | null;
}

/** `designs` → typed list (rows without a key dropped, duplicates kept once). */
export function readDesigns(raw: unknown): WishDesign[] {
  if (!Array.isArray(raw)) return [];
  const seen = new Set<string>();
  return raw.filter(isObj).flatMap((d): WishDesign[] => {
    const r = d as Partial<Record<keyof RawWishDesign, unknown>>;
    const key = str(r.key);
    if (key === null || seen.has(key)) return [];
    seen.add(key);
    return [{ key, name: str(r.name) ?? '', image: str(r.image) }];
  });
}

/** The design with this key, or null (no design / unknown to this list). */
export function designOf(designs: readonly WishDesign[], key: string | null): WishDesign | null {
  if (key === null) return null;
  return designs.find((d) => d.key === key) ?? null;
}

/** A design must be chosen before asking / buying (the item has designs). */
export function needsDesign(item: { designs: readonly WishDesign[] }): boolean {
  return item.designs.length > 0;
}

/** Body of »Prosi starša« (`POST /api/child/wishes`): `design` only when one was chosen. */
export function wishRequestBody(key: WishItemKey, design: string | null): { item_key: WishItemKey; design?: string } {
  return design === null ? { item_key: key } : { item_key: key, design };
}

/**
 * The design choice sent with a redeem (WISHES_API §4, confirmed by the backend): a single item →
 * `design`; the welcome bundle → `designs` (one per item key). `redeem.ts` sends only what is set.
 */
export interface WishDesignChoice {
  design?: string | null;
  designs?: Partial<Record<WishItemKey, string>> | null;
}

/** Keys that need a design pick for a product on this pet (the bundle: each of its items with designs). */
export function designKeysFor(productId: string, items: readonly { key: WishItemKey; designs: readonly WishDesign[] }[]): WishItemKey[] {
  return keysOfProduct(productId).filter((k) => items.some((i) => i.key === k && i.designs.length > 0));
}

/** The default pick per key: the given one (a wish's) when valid, else the first design. */
export function defaultDesigns(
  keys: readonly WishItemKey[],
  items: readonly { key: WishItemKey; designs: readonly WishDesign[] }[],
  given: Partial<Record<WishItemKey, string | null>> = {},
): Partial<Record<WishItemKey, string>> {
  const out: Partial<Record<WishItemKey, string>> = {};
  for (const key of keys) {
    const designs = items.find((i) => i.key === key)?.designs ?? [];
    const wanted = given[key] ?? null;
    const pick = designOf(designs, wanted) ?? designs[0] ?? null;
    if (pick !== null) out[key] = pick.key;
  }
  return out;
}

/**
 * The looks the pet's OPEN wishes ask for (item key → design), so a picker preselects what the
 * child is waiting for (David 2026-11-19). Several open wishes for one item → the oldest one.
 */
export function wantedDesigns(
  wishes: readonly Pick<ParentWish, 'pet_id' | 'item_key' | 'design' | 'created_at'>[],
  petId: number,
): Partial<Record<WishItemKey, string>> {
  const out: Partial<Record<WishItemKey, string>> = {};
  const since: Partial<Record<WishItemKey, number>> = {};
  for (const wish of wishes) {
    if (wish.pet_id !== petId || wish.design === null) continue;
    const at = ms(wish.created_at);
    const time = Number.isNaN(at) ? Number.POSITIVE_INFINITY : at;
    const seen = since[wish.item_key];
    if (seen !== undefined && seen <= time) continue;
    out[wish.item_key] = wish.design;
    since[wish.item_key] = time;
  }
  return out;
}

/** What a design picker for a purchase / assignment shows. */
export interface DesignPicker {
  /** The items whose look the parent chooses (in catalogue order). */
  keys: WishItemKey[];
  /** Picks that are not the parent's to change (a single item bought for the child's wish). */
  fixed: Partial<Record<WishItemKey, string>>;
  /** The preselected pick per item (+ the fixed ones). */
  picks: Partial<Record<WishItemKey, string>>;
}

/**
 * The picker of a product on a pet, or null when nothing is left to choose (buy at once).
 * - A single item: `fixed` (the wish's design) is bought as is; otherwise one choice.
 * - The welcome bundle (David 2026-11-19, all three items): ALWAYS all three items with designs,
 *   also the one of the wish it was opened from — nothing fixed, the parent may change any look.
 * Preselection per item: the fixed design, else the look an open wish of this pet asks for
 * (`wanted`, see `wantedDesigns`), else the item's first design.
 */
export function designPickerFor(
  productId: string,
  items: readonly { key: WishItemKey; designs: readonly WishDesign[] }[],
  fixed: Partial<Record<WishItemKey, string>> = {},
  wanted: Partial<Record<WishItemKey, string>> = {},
): DesignPicker | null {
  const all = designKeysFor(productId, items);
  const bundle = keyOfProduct(productId) === 'welcome_bundle';
  const locked: Partial<Record<WishItemKey, string>> = bundle ? {} : fixed;
  const keys = all.filter((k) => locked[k] === undefined);
  if (keys.length === 0) return null;
  const picks = { ...defaultDesigns(all, items, { ...wanted, ...fixed }), ...locked };
  return { keys, fixed: locked, picks };
}

/** The redeem design fields of a purchase: one key → `design`, the bundle → `designs`. */
export function designChoiceFor(productId: string, picks: Partial<Record<WishItemKey, string>>): WishDesignChoice {
  const keys = keysOfProduct(productId);
  if (keyOfProduct(productId) === 'welcome_bundle') {
    const designs: Partial<Record<WishItemKey, string>> = {};
    for (const k of keys) if (picks[k] !== undefined) designs[k] = picks[k];
    return Object.keys(designs).length > 0 ? { designs } : {};
  }
  const design = keys.length === 1 ? (picks[keys[0]] ?? null) : null;
  return design === null ? {} : { design };
}

// ──────────────────────────────────────────────────────────────
//  Child pet state `wishes` block
// ──────────────────────────────────────────────────────────────

export interface ChildTreats {
  left: number;
  given_today: number;
  daily_limit: number;
  /**
   * David 2026-11-15 (the general media rule): the treat's animation is there (server
   * `wishes.treats.ready`). False = »Priboljšek« is disabled (»se pripravlja«) — the server
   * refuses the give with 422 `media_not_ready` and nothing is used up. Absent (older server) → true.
   */
  ready: boolean;
}

export interface ChildWishesState {
  open_count: number;
  items: { key: string; variant: string; media_ready: boolean }[];
  treats: ChildTreats;
}

/** `state.wishes`; missing / not an object → null (older server: no »Želje«, no »Priboljšek«). */
export function readChildWishesState(raw: unknown): ChildWishesState | null {
  if (!isObj(raw)) return null;
  const t = isObj(raw.treats) ? raw.treats : {};
  const items = Array.isArray(raw.items)
    ? raw.items.filter(isObj).flatMap((i) => {
        const key = str(i.key);
        return key === null ? [] : [{ key, variant: str(i.variant) ?? '', media_ready: i.media_ready === true }];
      })
    : [];
  return {
    open_count: count(raw.open_count),
    items,
    treats: { left: count(t.left), given_today: count(t.given_today), daily_limit: count(t.daily_limit, 2), ready: t.ready !== false },
  };
}

/**
 * »Priboljšek« is shown but OFF: the pet has treats and their animation is not ready yet
 * (David 2026-11-15 — a feature is never usable without its animation). The chip is disabled
 * and the HUD says »Priboljški se še pripravljajo«; `PetUpdated` `item_media_ready` (and the
 * `item_ready` push) refetch the state, which turns it on.
 */
export function treatsPreparing(wishes: ChildWishesState | null): boolean {
  return wishes !== null && wishes.treats.left > 0 && !wishes.treats.ready;
}

/**
 * »Darilo je na poti« (David 2026-11-27, a tester played on with the old toy and only found
 * »Na poti …« inside »Želje«): the variants of the pet's bought durable items that are not
 * there yet (`media_ready` false). The pet screen says so until `PetUpdated`
 * `item_media_ready` (and the `item_ready` push) refetch the state. Treats have their own
 * line (`treatsPreparing`). Nothing here mentions pictures or videos.
 */
export function giftsOnTheWay(wishes: ChildWishesState | null): string[] {
  return wishes === null ? [] : wishes.items.filter((i) => !i.media_ready).map((i) => i.variant);
}

/**
 * The parent's »Kupljeno« answer: something the pet now owns is still on its way (a bought
 * durable item without its content yet, or treats that are still »preparing«).
 */
export function anyOnTheWay(items: readonly ParentPetItem[]): boolean {
  return items.some((i) => (i.owned && !i.media_ready) || i.preparing);
}

/** »Priboljšek« is on the pet screen only while the pet has treats. */
export function showTreatButton(wishes: ChildWishesState | null, locked: boolean): boolean {
  return wishes !== null && !locked && wishes.treats.left > 0;
}

/** Today's treats are used up (the server also answers 422 `treat_limit_today`). */
export function treatLimitReached(treats: ChildTreats): boolean {
  return treats.daily_limit > 0 && treats.given_today >= treats.daily_limit;
}

// ──────────────────────────────────────────────────────────────
//  Child catalogue (`GET /api/child/wishes`)
// ──────────────────────────────────────────────────────────────

export type ChildItemStatus = 'available' | 'requested' | 'declined_recently' | 'owned';

export interface ChildWishItem {
  key: WishItemKey;
  kind: 'durable' | 'consumable';
  variant: WishVariant;
  status: ChildItemStatus;
  wish_id: number | null;
  retry_at: string | null;
  media_ready: boolean;
  /** Treats only (null for a durable item). */
  treats_left: number | null;
  /** Treats only: the pet has treats and the server says they are not ready yet (`media_ready` false). */
  preparing: boolean;
  /** M6-W03 designs of this item (treats / older server: []). */
  designs: WishDesign[];
  /** The owned / requested design (null = none / older server). */
  design: string | null;
}

export interface ChildWishes {
  pet_id: number;
  species: 'dog' | 'cat';
  open_count: number;
  open_limit: number;
  can_wish: boolean;
  blocked_reason: 'game_over' | 'payment_required' | 'pet_not_started' | null;
  items: ChildWishItem[];
}

const STATUSES: readonly ChildItemStatus[] = ['available', 'requested', 'declined_recently', 'owned'];

export function readChildWishes(raw: unknown): ChildWishes | null {
  if (!isObj(raw)) return null;
  const species = raw.species === 'cat' ? 'cat' : 'dog';
  const items: ChildWishItem[] = Array.isArray(raw.items)
    ? raw.items.filter(isObj).flatMap((i): ChildWishItem[] => {
        if (!isWishItemKey(i.key)) return []; // a key this build can't show (or the bundle) is left out
        const status = (STATUSES as readonly unknown[]).includes(i.status) ? (i.status as ChildItemStatus) : 'available';
        const treatsLeft = i.key === 'treats' ? count(i.treats_left) : null;
        return [
          {
            key: i.key,
            kind: i.key === 'treats' ? 'consumable' : 'durable',
            variant: variantFor(i.key, i.variant, species),
            status,
            wish_id: num(i.wish_id),
            retry_at: str(i.retry_at),
            media_ready: i.media_ready === true,
            treats_left: treatsLeft,
            preparing: i.key === 'treats' && (treatsLeft ?? 0) > 0 && i.media_ready === false,
            designs: i.key === 'treats' ? [] : readDesigns(i.designs),
            design: str(i.design),
          },
        ];
      })
    : [];
  const blocked =
    raw.blocked_reason === 'game_over' || raw.blocked_reason === 'payment_required' || raw.blocked_reason === 'pet_not_started'
      ? raw.blocked_reason
      : null;
  return {
    pet_id: count(raw.pet_id),
    species,
    open_count: count(raw.open_count),
    open_limit: count(raw.open_limit, 3),
    // A server that predates `can_wish` → assume yes; a blocked reason always means no.
    can_wish: raw.can_wish !== false && blocked === null,
    blocked_reason: blocked,
    items,
  };
}

/** Treats may be wished only while ≤ 2 are left (WISHES_API §2 `treats_still_left`). */
export const TREATS_WISH_MAX_LEFT = 2;

/**
 * What one catalogue row shows on the child side. The child never sees money: a declined
 * wish is only »Mogoče kdaj drugič«.
 * - `ask` — »Prosi starša« (enabled)
 * - `limit` — the button is off: 3 open wishes already
 * - `requested` — »Prošnja poslana«
 * - `declined` — »Mogoče kdaj drugič« (until `retry_at`; after it the row is `ask` again)
 * - `owned` — »Že ima«; `on_the_way` — owned, media not ready yet (»Na poti …«)
 * - `treats_left` — treats: still more than 2 left (no button, »Še N priboljškov«)
 * - `blocked` — the pet can't wish now (game over / waiting for a purchase): no button
 */
export type ChildRowState = 'ask' | 'limit' | 'requested' | 'declined' | 'owned' | 'on_the_way' | 'treats_left' | 'blocked';

export function childRowState(item: ChildWishItem, wishes: Pick<ChildWishes, 'open_count' | 'open_limit' | 'can_wish'>, nowMs: number): ChildRowState {
  if (item.status === 'owned') return item.media_ready ? 'owned' : 'on_the_way';
  if (item.status === 'requested') return 'requested';
  if (item.status === 'declined_recently') {
    const retry = ms(item.retry_at);
    // No retry time → stays »Mogoče kdaj drugič« until the server says otherwise.
    if (!Number.isFinite(retry) || nowMs < retry) return 'declined';
  }
  if (!wishes.can_wish) return 'blocked';
  if (item.key === 'treats' && (item.treats_left ?? 0) > TREATS_WISH_MAX_LEFT) return 'treats_left';
  if (wishes.open_count >= wishes.open_limit) return 'limit';
  return 'ask';
}

/** The catalogue after a successful wish: the row turns »Prošnja poslana«, the count follows the server. */
export function applyWishCreated(wishes: ChildWishes, key: WishItemKey, wishId: number | null, openCount: number | null, design: string | null = null): ChildWishes {
  return {
    ...wishes,
    open_count: openCount ?? wishes.open_count + 1,
    items: wishes.items.map((i) => (i.key === key ? { ...i, status: 'requested', wish_id: wishId, retry_at: null, design: design ?? i.design } : i)),
  };
}

/** Machine reason of a refused child wish / treat (422 / 423 `reason`), or null. */
export function errorReason(error: unknown): string | null {
  if (!(error instanceof ApiError) || !isObj(error.data)) return null;
  return str(error.data.reason);
}

/**
 * A 404 that means "this server has no wishes" (route missing on an old server). The child
 * catalogue's own 404 `no_pet` and the parent's `pet_not_found` are real answers, not this.
 */
export function isFeatureMissing(error: unknown): boolean {
  if (!(error instanceof ApiError) || error.status !== 404) return false;
  const reason = errorReason(error);
  return reason === null;
}

// ──────────────────────────────────────────────────────────────
//  Treat answer (`POST /api/child/pet/treat`)
// ──────────────────────────────────────────────────────────────

export interface TreatResult {
  treats_left: number;
  given_today: number;
  daily_limit: number;
  /** URL of the treat clip when the server sent one (W03), else null → picture + hearts. */
  clipUrl: string | null;
  /** The answer's child pet state (QA #416 m11), set by `useGiveTreat`; absent = older contract. */
  state?: ChildPetState | null;
}

/**
 * `media` is »PetMedia | null« in the contract. M6-W03: a full media payload carries the clip as
 * `items.treats.video` (the HUD prefers the pet state's own `media.items.treats`; this is the
 * fallback); older shapes `url` / `video_url` / `current_video_url` / `videos.treat` still work.
 */
export function treatClipUrl(media: unknown): string | null {
  if (!isObj(media)) return null;
  const videos = isObj(media.videos) ? media.videos : {};
  const items = isObj(media.items) ? media.items : {};
  const treats = isObj(items.treats) ? items.treats : {};
  return str(treats.video) ?? str(media.video_url) ?? str(media.url) ?? str(media.current_video_url) ?? str(videos.treat) ?? null;
}

export function readTreatResult(raw: unknown): TreatResult | null {
  if (!isObj(raw) || num(raw.treats_left) === null) return null;
  return {
    treats_left: count(raw.treats_left),
    given_today: count(raw.given_today),
    daily_limit: count(raw.daily_limit, 2),
    clipUrl: treatClipUrl(raw.media),
  };
}

/** `media_not_ready` (David 2026-11-15): the treat's animation is not there yet — nothing was used up. */
export type TreatFailure = 'no_treats' | 'treat_limit_today' | 'pet_sleeping' | 'media_not_ready';

export function treatFailureOf(error: unknown): TreatFailure | null {
  if (!(error instanceof ApiError) || error.status !== 422) return null;
  const reason = errorReason(error);
  return reason === 'no_treats' || reason === 'treat_limit_today' || reason === 'pet_sleeping' || reason === 'media_not_ready' ? reason : null;
}

// ──────────────────────────────────────────────────────────────
//  Parent list (`GET /api/parent/wishes`)
// ──────────────────────────────────────────────────────────────

export interface ParentWish {
  id: number;
  pet_id: number;
  pet_name: string | null;
  species: 'dog' | 'cat';
  child_id: number;
  child_name: string;
  item_key: WishItemKey;
  variant: WishVariant;
  product_id: string;
  created_at: string | null;
  bundle_product_id: string | null;
  /** M6-W03: the design the child asked for (null = none / older server). */
  design: string | null;
  /** The item's designs when the row carries them (else read them from the pet's items). */
  designs: WishDesign[];
}

export interface ParentPetItem {
  key: WishItemKey;
  variant: WishVariant;
  product_id: string;
  owned: boolean;
  media_ready: boolean;
  treats_left: number | null;
  /** Treats only: the pet has treats and the server says they are not ready yet (`media_ready` false). */
  preparing: boolean;
  /** M6-W03 designs of this item (treats / older server: []). */
  designs: WishDesign[];
  /** The owned design (null = none / not owned / older server). */
  design: string | null;
}

export interface ParentWishPet {
  pet_id: number;
  pet_name: string | null;
  species: 'dog' | 'cat';
  bundle_eligible: boolean;
  /** Store product of the welcome bundle for this pet (server field; fallback = the known id). */
  bundle_product_id: string | null;
  items: ParentPetItem[];
}

export interface ParentWishes {
  open_count: number;
  wishes: ParentWish[];
  pets: ParentWishPet[];
  unassigned_credits: UnassignedCredit[];
}

export interface UnassignedCredit {
  product_id: string;
  count: number;
  /** Catalogue key from the server (`item_key`); fallback = the known product id; null = unknown (generic label). */
  item_key: ShopKey | null;
}

export function readParentPetItems(raw: unknown, species: 'dog' | 'cat'): ParentPetItem[] {
  if (!Array.isArray(raw)) return [];
  return raw.filter(isObj).flatMap((i): ParentPetItem[] => {
    if (!isWishItemKey(i.key)) return [];
    return [
      {
        key: i.key,
        variant: variantFor(i.key, i.variant, species),
        product_id: str(i.product_id) ?? WISH_PRODUCT_IDS[i.key],
        owned: i.owned === true,
        media_ready: i.media_ready === true,
        treats_left: i.key === 'treats' ? count(i.treats_left) : null,
        preparing: i.key === 'treats' && count(i.treats_left) > 0 && i.media_ready === false,
        designs: i.key === 'treats' ? [] : readDesigns(i.designs),
        design: str(i.design),
      },
    ];
  });
}

export function readParentWishes(raw: unknown): ParentWishes | null {
  if (!isObj(raw)) return null;
  const wishes: ParentWish[] = Array.isArray(raw.wishes)
    ? raw.wishes.filter(isObj).flatMap((w): ParentWish[] => {
        const id = num(w.id);
        const petId = num(w.pet_id);
        if (id === null || petId === null || !isWishItemKey(w.item_key)) return [];
        const species = w.species === 'cat' ? 'cat' : 'dog';
        return [
          {
            id,
            pet_id: petId,
            pet_name: str(w.pet_name),
            species,
            child_id: count(w.child_id),
            child_name: str(w.child_name) ?? '',
            item_key: w.item_key,
            variant: variantFor(w.item_key, w.variant, species),
            product_id: str(w.product_id) ?? WISH_PRODUCT_IDS[w.item_key],
            created_at: str(w.created_at),
            bundle_product_id: str(w.bundle_product_id),
            design: str(w.design),
            designs: readDesigns(w.designs),
          },
        ];
      })
    : [];
  const pets: ParentWishPet[] = Array.isArray(raw.pets)
    ? raw.pets.filter(isObj).flatMap((p): ParentWishPet[] => {
        const petId = num(p.pet_id);
        if (petId === null) return [];
        const species = p.species === 'cat' ? 'cat' : 'dog';
        const eligible = p.bundle_eligible === true;
        // QA #416 m13: the server's `bundle_product_id`; an older payload without it → the known id.
        const bundle = 'bundle_product_id' in p ? str(p.bundle_product_id) : eligible ? WISH_PRODUCT_IDS.welcome_bundle : null;
        return [{ pet_id: petId, pet_name: str(p.pet_name), species, bundle_eligible: eligible, bundle_product_id: eligible ? bundle : null, items: readParentPetItems(p.items, species) }];
      })
    : [];
  // QA #416 m13: the server sends `item_key` per credit (it only lists wish credits) — no
  // filtering by hard-coded product ids; an older payload without it falls back to the known ids.
  const credits: UnassignedCredit[] = Array.isArray(raw.unassigned_credits)
    ? raw.unassigned_credits.filter(isObj).flatMap((c) => {
        const productId = str(c.product_id);
        const n = count(c.count);
        if (productId === null || n === 0) return [];
        const itemKey = isShopKey(c.item_key) ? c.item_key : keyOfProduct(productId);
        return [{ product_id: productId, count: n, item_key: itemKey }];
      })
    : [];
  return { open_count: count(raw.open_count, wishes.length), wishes, pets, unassigned_credits: credits };
}

/** Dashboard `wishes_open_count`; missing (older server) → null = no »Želje« row. */
export function readWishesOpenCount(dashboard: unknown): number | null {
  if (!isObj(dashboard)) return null;
  const n = num(dashboard.wishes_open_count);
  return n === null ? null : Math.max(0, Math.round(n));
}

/**
 * The bundle offer for a wish (shown in its own »Paket Dobrodošlica« section): only when the server set `bundle_product_id` (the wish is
 * for bed / bowls / toy_1 and the pet owns none of the three) and the store has the bundle.
 */
export function showBundleOffer(wish: Pick<ParentWish, 'bundle_product_id'>, storeHas: (productId: string) => boolean): boolean {
  return wish.bundle_product_id !== null && storeHas(wish.bundle_product_id);
}

/**
 * The separate »Paket Dobrodošlica« section (David 2026-11-25): one offer per pet that has an
 * open wish the server attached the bundle to (`bundle_product_id`) and the store has the bundle.
 * The first such wish of the pet (list order) is the one the purchase resolves — its design is
 * the fixed pick of the bundle picker, as before when the button sat under the wish card.
 */
export interface BundleOffer {
  pet_id: number;
  species: 'dog' | 'cat';
  pet_name: string | null;
  productId: string;
  wish: ParentWish;
}

export function bundleOffersOf(data: ParentWishes | null, storeHas: (productId: string) => boolean): BundleOffer[] {
  const out: BundleOffer[] = [];
  for (const wish of data?.wishes ?? []) {
    if (!showBundleOffer(wish, storeHas) || wish.bundle_product_id === null) continue;
    if (out.some((o) => o.pet_id === wish.pet_id)) continue;
    out.push({ pet_id: wish.pet_id, species: wish.species, pet_name: wish.pet_name, productId: wish.bundle_product_id, wish });
  }
  return out;
}

/** Store product ids of the bundle's three single items for a pet (its items' ids; fallback the known ids). */
export function bundleItemProductIds(pet: Pick<ParentWishPet, 'items'> | null): string[] {
  return BUNDLE_KEYS.map((key) => pet?.items.find((i) => i.key === key)?.product_id ?? WISH_PRODUCT_IDS[key]);
}

/** The store fields the saving line reads (RevenueCat `PurchasesStoreProduct`). */
export interface StorePrice {
  price: number;
  currencyCode: string;
  priceString: string;
}

interface PriceShape {
  prefix: string;
  suffix: string;
  decimals: number;
  decimalSep: string;
  groupSep: string;
}

const PRICE_NUMBER = /\d(?:[\d.,\s\u00a0\u202f']*\d)?/;

function renderAmount(minor: number, shape: Pick<PriceShape, 'decimals' | 'decimalSep' | 'groupSep'>): string {
  const factor = 10 ** shape.decimals;
  const whole = String(Math.floor(minor / factor)).replace(/\B(?=(\d{3})+(?!\d))/g, shape.groupSep);
  if (shape.decimals === 0) return whole;
  return `${whole}${shape.decimalSep}${String(minor % factor).padStart(shape.decimals, '0')}`;
}

/** How the store printed this price — only a shape that reproduces `priceString` exactly from `price`. */
function priceShapeOf(product: StorePrice): PriceShape | null {
  if (!Number.isFinite(product.price) || product.price <= 0) return null;
  const match = PRICE_NUMBER.exec(product.priceString);
  if (match === null) return null;
  const digits = match[0];
  const prefix = product.priceString.slice(0, match.index);
  const suffix = product.priceString.slice(match.index + digits.length);
  for (const decimals of [2, 0, 3, 1]) {
    for (const decimalSep of decimals === 0 ? [''] : [',', '.']) {
      for (const groupSep of ['', '.', ',', ' ', '\u00a0', '\u202f', "'"]) {
        if (groupSep !== '' && groupSep === decimalSep) continue;
        const shape = { prefix, suffix, decimals, decimalSep, groupSep };
        if (renderAmount(Math.round(product.price * 10 ** decimals), shape) === digits) return shape;
      }
    }
  }
  return null;
}

/**
 * »Posamezno …« under the bundle (David 2026-11-25): the sum of the three single store prices,
 * printed the way the store printed them. Any single price missing, a different currency or a
 * price string this can't reproduce → null (no line) — never an invented or hard-coded price.
 */
export function bundleSeparateTotal(products: readonly (StorePrice | null)[]): string | null {
  if (products.length !== BUNDLE_KEYS.length) return null;
  const shapes: PriceShape[] = [];
  for (const product of products) {
    if (product === null) return null;
    const shape = priceShapeOf(product);
    if (shape === null) return null;
    shapes.push(shape);
  }
  const first = shapes[0];
  const currency = (products[0] as StorePrice).currencyCode;
  const same = shapes.every(
    (s, i) => s.prefix === first.prefix && s.suffix === first.suffix && s.decimals === first.decimals && s.decimalSep === first.decimalSep && (products[i] as StorePrice).currencyCode === currency,
  );
  if (!same) return null;
  const groupSep = shapes.find((s) => s.groupSep !== '')?.groupSep ?? (first.decimalSep === ',' ? '.' : ',');
  const minor = (products as StorePrice[]).reduce((sum, p) => sum + Math.round(p.price * 10 ** first.decimals), 0);
  return `${first.prefix}${renderAmount(minor, { ...first, groupSep })}${first.suffix}`;
}

/** What the surprise list shows for one item of a pet. */
export type ParentItemState = 'buy' | 'owned' | 'on_the_way';

export function parentItemState(item: ParentPetItem): ParentItemState {
  if (item.key === 'treats' || !item.owned) return 'buy';
  return item.media_ready ? 'owned' : 'on_the_way';
}

/** Store product ids the parent screen needs prices for (deduplicated, stable order). */
export function productIdsOf(data: ParentWishes | null): string[] {
  const ids = new Set<string>();
  for (const w of data?.wishes ?? []) {
    ids.add(w.product_id);
    if (w.bundle_product_id) {
      ids.add(w.bundle_product_id);
      // »Posamezno …« under the bundle needs the three single prices too.
      for (const id of bundleItemProductIds(data?.pets.find((p) => p.pet_id === w.pet_id) ?? null)) ids.add(id);
    }
  }
  for (const p of data?.pets ?? []) {
    for (const i of p.items) ids.add(i.product_id);
    if (p.bundle_eligible && p.bundle_product_id) {
      ids.add(p.bundle_product_id);
      for (const id of bundleItemProductIds(p)) ids.add(id);
    }
  }
  return [...ids].sort();
}

// ──────────────────────────────────────────────────────────────
//  QA #416 m4: is a purchase still possible on fresh data?
// ──────────────────────────────────────────────────────────────

export interface PurchaseTarget {
  petId: number;
  productId: string;
  wishId: number | null;
}

/**
 * Checked on a fresh `GET /api/parent/wishes` right before the store sheet opens (another
 * parent may have bought / declined meanwhile):
 * - `wish_gone` — the wish is no longer open;
 * - `pet_gone` — the pet can't receive items any more;
 * - `owned` — the pet already owns the (durable) item;
 * - `bundle_not_eligible` — the pet owns one of the bundle's items now.
 */
export type PurchaseCheck = 'ok' | 'wish_gone' | 'pet_gone' | 'owned' | 'bundle_not_eligible';

export function purchaseStillPossible(data: ParentWishes, target: PurchaseTarget): PurchaseCheck {
  if (target.wishId !== null && !data.wishes.some((w) => w.id === target.wishId)) return 'wish_gone';
  const pet = data.pets.find((p) => p.pet_id === target.petId);
  if (!pet) return 'pet_gone';
  const isBundle = pet.bundle_product_id === target.productId || keyOfProduct(target.productId) === 'welcome_bundle';
  if (isBundle) return pet.bundle_eligible ? 'ok' : 'bundle_not_eligible';
  const item = pet.items.find((i) => i.product_id === target.productId);
  if (item && item.key !== 'treats' && item.owned) return 'owned';
  return 'ok';
}

/**
 * The design a parent wish row shows: from the row's own `designs`, else the pet's item designs.
 * A key the lists don't know → a nameless placeholder (the card shows the item name).
 */
export function wishDesign(wish: Pick<ParentWish, 'design' | 'designs' | 'pet_id' | 'item_key'>, pets: readonly ParentWishPet[]): WishDesign | null {
  if (wish.design === null) return null;
  const petItems = pets.find((p) => p.pet_id === wish.pet_id)?.items ?? [];
  const fromPet = petItems.find((i) => i.key === wish.item_key)?.designs ?? [];
  return designOf(wish.designs, wish.design) ?? designOf(fromPet, wish.design) ?? { key: wish.design, name: '', image: null };
}
