<?php

namespace App\Http\Controllers;

use App\Exceptions\WishException;
use App\Http\Controllers\Concerns\HandlesChildPet;
use App\Http\Requests\ChildPetRequest;
use App\Http\Requests\CreateWishRequest;
use App\Http\Requests\ParentWishesRequest;
use App\Http\Requests\RedeemItemRequest;
use App\Http\Resources\ChildPetStateResource;
use App\Models\Pet;
use App\Models\PetWish;
use App\Models\User;
use App\Services\FamilyDashboardService;
use App\Services\FamilyService;
use App\Services\WishCreditService;
use App\Services\WishService;
use Illuminate\Http\JsonResponse;

/**
 * »Želje« (M6-W01 / W02, docs/engineering/WISHES_API.md): the child's wish
 * catalogue and treats, the parent's wish list, decline and redeem. Rules in
 * WishService / WishCreditService.
 */
class WishController extends Controller
{
    use HandlesChildPet;

    public function __construct(
        private readonly WishService $wishes,
        private readonly WishCreditService $credits,
        private readonly FamilyService $families,
        private readonly FamilyDashboardService $dashboard,
    ) {}

    /**
     * The child's wish catalogue for their pet: every item (not the bundle)
     * with `status` available | requested | declined_recently | owned (treats
     * carry `treats_left`), `open_count` / `open_limit` (3, all pets of the
     * child), `can_wish` (+ `blocked_reason` game_over | pet_not_started |
     * payment_required). M6-W03: every row lists its `designs` (key, name in the
     * request language, catalogue picture URL or null; treats: []), `design` = the
     * owned / requested design (else null), and owned rows carry the real
     * `media_ready`. 404 `no_pet`.
     *
     * GET /api/child/wishes
     */
    public function childIndex(ChildPetRequest $request): JsonResponse
    {
        $pet = $this->childPet($request);
        $c = $this->wishes->childCatalogue($pet, $request->user());

        return response()->json([
            /** @var int */
            'pet_id' => $c['pet_id'],
            /** @var 'dog'|'cat' */
            'species' => $c['species'],
            /** @var int */
            'open_count' => $c['open_count'],
            /** @var int */
            'open_limit' => $c['open_limit'],
            /** @var bool */
            'can_wish' => $c['can_wish'],
            // Null while the child can wish (QA #417 m10: always present, typed).
            /** @var 'game_over'|'pet_not_started'|'payment_required'|null */
            'blocked_reason' => $c['blocked_reason'] ?? null,
            /** @var list<array{key: 'bed'|'bowls'|'toy_1'|'toy_2'|'collar'|'treats', kind: 'durable'|'consumable', variant: string, designs: list<array{key: string, name: string, image: string|null}>, design: string|null, status: 'available'|'requested'|'declined_recently'|'owned', wish_id?: int, requested_at?: string, retry_at?: string, media_ready?: bool, treats_left?: int}> */
            'items' => $c['items'],
        ]);
    }

    /**
     * Wish for an item (push to the parents, max one per child per 10 min).
     * M6-W03: `design` = one of the row's `designs[].key` (missing → the item's
     * first design, for app builds without the picker; must be absent for treats).
     * 422 wish_limit_reached | already_requested | already_owned |
     * declined_recently (+ retry_at) | treats_still_left | unknown_item |
     * bundle_not_wishable | invalid_design; 423 game_over | pet_not_started | payment_required.
     *
     * POST /api/child/wishes
     */
    public function store(CreateWishRequest $request): JsonResponse
    {
        $pet = $this->childPet($request);
        /** @var User $child */
        $child = $request->user();

        try {
            $wish = $this->wishes->create($pet, $child, $request->itemKey(), $request->design());
        } catch (WishException $e) {
            return response()->json($e->body(), $e->status);
        }

        return response()->json([
            'wish' => [
                'id' => $wish->id,
                /** @var 'bed'|'bowls'|'toy_1'|'toy_2'|'collar'|'treats' */
                'item_key' => $wish->item_key,
                // M6-W03: the design picked (null for treats).
                'design' => $wish->design,
                /** @var 'open' */
                'status' => $wish->status->value,
                'created_at' => $wish->created_at->copy()->setTimezone($pet->effectiveTimezone())->toIso8601String(),
            ],
            /** @var int */
            'open_count' => $this->wishes->openCountOfChild($child),
        ], 201);
    }

    /**
     * Give the pet one treat (max 2 per family-local day; looks only — never a
     * need, score or certificate). 200 {treats_left, given_today, daily_limit,
     * media: the treat clip (M6-W03 — `media.items.treats` + `video_url` / `url`)
     * or null for a pet without AI media}; 422 no_treats | media_not_ready (David
     * 2026-11-15: the treat clip is not there yet — `state.wishes.treats.ready`
     * false, the app shows »se pripravlja«; nothing is used up) | treat_limit_today
     * (+ next_at = the next local midnight) | pet_sleeping (+ next_at = wake time);
     * 423 as every child action. Every body carries `state`.
     *
     * POST /api/child/pet/treat
     */
    public function treat(ChildPetRequest $request): JsonResponse
    {
        $pet = $this->childPet($request);
        $result = $this->wishes->giveTreat($pet, $request->user());
        $tz = $pet->effectiveTimezone();
        $state = (new ChildPetStateResource($pet->refresh()))->toArray($request);
        $counts = [
            /** @var int */
            'treats_left' => $result['treats_left'],
            /** @var int */
            'given_today' => $result['given_today'],
            'daily_limit' => WishService::TREATS_PER_DAY,
        ];

        if ($result['status'] === 'locked') {
            return response()->json([
                'message' => 'The pet is locked right now.',
                'status' => 'locked',
                'reason' => $result['lock']->value,
                'locked_until' => $state['lock']['until'],
                'state' => $state,
            ], 423);
        }
        if ($result['status'] === 'refused') {
            return response()->json(array_merge([
                'message' => match ($result['reason']) {
                    'no_treats' => 'No treats left.',
                    'treat_limit_today' => 'Enough treats for today.',
                    'media_not_ready' => 'The treats are still being prepared.',
                    default => 'The pet is sleeping.',
                },
                'status' => 'refused',
                'reason' => $result['reason'],
                'next_at' => $result['next_at']?->copy()->setTimezone($tz)->toIso8601String(),
            ], $counts, ['state' => $state]), 422);
        }

        return response()->json(array_merge(['status' => 'accepted'], $counts, [
            // M6-W03: the treat clip of the pet's current picture (signed URLs of our files, never fal):
            // `image`, `video`, `video_seconds`, `loop` (false) as `media.items.treats`, plus `video_url` /
            // `url` (what the M6-W04 app reads). Null for a pet without AI media (a treat is never given
            // while the clip is being made — 422 media_not_ready).
            /** @var array{image: string|null, video: string|null, video_seconds: float|null, loop: bool, video_url: string|null, url: string|null}|null */
            'media' => $this->wishes->treatMedia($pet),
            'state' => $state,
        ]));
    }

    /**
     * The family's open wishes (newest first), the pets that can receive items
     * (with their items and `bundle_eligible`) and purchases not yet on a pet
     * (`unassigned_credits`).
     *
     * GET /api/parent/wishes
     */
    public function parentIndex(ParentWishesRequest $request): JsonResponse
    {
        /** @var User $parent */
        $parent = $request->user();

        $list = $this->wishes->parentList($this->families->familyOf($parent));

        return response()->json([
            /** @var int */
            'open_count' => $list['open_count'],
            /** @var list<array{id: int, pet_id: int, pet_name: string|null, species: 'dog'|'cat', child_id: int, child_name: string|null, item_key: 'bed'|'bowls'|'toy_1'|'toy_2'|'collar'|'treats', variant: string, design: string|null, product_id: string|null, status: 'open', created_at: string, bundle_product_id: string|null}> */
            'wishes' => $list['wishes'],
            /** @var list<array{pet_id: int, pet_name: string|null, species: 'dog'|'cat', bundle_eligible: bool, bundle_product_id: string|null, items: list<array{key: 'bed'|'bowls'|'toy_1'|'toy_2'|'collar'|'treats', variant: string, product_id: string, designs: list<array{key: string, name: string, image: string|null}>, design: string|null, owned?: bool, media_ready?: bool, treats_left?: int}>}> */
            'pets' => $list['pets'],
            /** @var list<array{product_id: string, item_key: 'bed'|'bowls'|'toy_1'|'toy_2'|'collar'|'treats'|'welcome_bundle', count: int}> */
            'unassigned_credits' => $list['unassigned_credits'],
        ]);
    }

    /**
     * »Ne zdaj«: the child may ask for the same item again after 7 days.
     * 404 another family's / unknown wish; 422 wish_not_open.
     *
     * POST /api/parent/wishes/{wish}/decline
     */
    public function decline(ParentWishesRequest $request, string $wish): JsonResponse
    {
        /** @var User $parent */
        $parent = $request->user();
        $family = $this->families->familyOf($parent);
        $row = $family !== null && ctype_digit($wish)
            ? PetWish::whereKey((int) $wish)->whereIn('pet_id', Pet::where('family_id', $family->id)->select('id'))->first()
            : null;
        if ($row === null) {
            return response()->json(['message' => 'No such wish in your family.', 'reason' => 'wish_not_found'], 404);
        }

        try {
            $declined = $this->wishes->decline($row, $parent);
        } catch (WishException $e) {
            return response()->json($e->body(), $e->status);
        }

        return response()->json([
            'wish' => [
                'id' => $declined->id,
                /** @var 'declined' */
                'status' => $declined->status->value,
            ],
            /** @var int */
            'open_count' => $this->wishes->openCountOfFamily($family),
        ]);
    }

    /**
     * Put a bought item on the pet right after the store purchase: the
     * family's oldest unused wish credit of `product_id`. Optional `wish_id`
     * (an open wish of this pet the product covers) → bought; other open
     * wishes of the pet for a covered key → cancelled. Header
     * `Idempotency-Key` (store transaction id): a repeat → `already_assigned`.
     * M6-W03: the item gets the wish's design; without a wish `design` (missing
     * → the item's first design); the bundle `designs` {bed, bowls, toy_1} (each
     * missing → first design; a valid pick wins also for the wished item, else
     * it keeps the wish's — David 2026-11-19). The item's AI
     * content is queued at once (`media_ready` false until it is there).
     * 409 no_credit (retry); 422 already_owned | bundle_not_eligible |
     * unknown_product | pet_not_active | wish_mismatch; 404 pet_not_found.
     *
     * POST /api/parent/pets/{pet}/items/redeem
     */
    public function redeem(RedeemItemRequest $request, string $pet): JsonResponse
    {
        /** @var User $parent */
        $parent = $request->user();
        $family = $this->families->familyOf($parent);
        $target = $family !== null ? $this->dashboard->targetPet($family, $pet) : null;
        if ($target === null || ! $parent->can('manage', $target)) {
            return response()->json(['message' => 'No such pet in your family.', 'reason' => 'pet_not_found'], 404);
        }

        try {
            // Unborn / game over / payment_required → 422 pet_not_active; a repeated
            // Idempotency-Key for another pet → 422 wish_mismatch (QA #417).
            $result = $this->credits->redeem($target, $parent, $request->productId(), $request->wishId(), $request->idempotencyKey(), $request->design(), $request->designs());
        } catch (WishException $e) {
            return response()->json($e->body(), $e->status);
        }

        return response()->json([
            /** @var 'assigned'|'already_assigned' */
            'status' => $result['status'],
            /** @var list<array{key: 'bed'|'bowls'|'toy_1'|'toy_2'|'collar'|'treats', variant: string, product_id: string, designs: list<array{key: string, name: string, image: string|null}>, design: string|null, owned?: bool, media_ready?: bool, treats_left?: int}> */
            'items' => $this->wishes->parentItems($result['pet']->fresh() ?? $result['pet']),
            /** @var int */
            'open_count' => $this->wishes->openCountOfFamily($family),
        ]);
    }
}
