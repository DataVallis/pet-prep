<?php

namespace App\Http\Controllers;

use App\Exceptions\ChapterException;
use App\Http\Requests\StartChapterRequest;
use App\Models\Pet;
use App\Models\User;
use App\Services\ChapterService;
use App\Services\FamilyDashboardService;
use App\Services\FamilyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Chapters of the same pet (CHAPTERS_SPEC, David 2026-12-05): the parent's chapter card and
 * starting chapter 2 »Najstnik« with a store purchase. Parents only (purchases live only in the
 * parent app); another family's pet → 404 `pet_not_found`.
 */
class ChapterController extends Controller
{
    public function __construct(
        private readonly FamilyService $families,
        private readonly FamilyDashboardService $dashboard,
        private readonly ChapterService $chapters,
    ) {}

    /**
     * The pet's current chapter and whether the next one can be started.
     *
     * `next.status`: `available` | `not_finished` | `not_puppy` | `not_dog` | `not_challenge` |
     * `legacy` | `game_over` | `refunded` | `last_chapter` | `unavailable` (not offered to this
     * family yet — admin switch). `age_frozen` = the dog stopped ageing (O1: the chapter is over
     * and the next one is not bought).
     *
     * GET /api/parent/pets/{pet}/chapters
     */
    public function show(Request $request, string $pet): JsonResponse
    {
        $target = $this->target($request, $pet);
        if ($target === null) {
            return response()->json(['message' => 'No such pet in your family.', 'reason' => 'pet_not_found'], 404);
        }

        return response()->json($this->chapters->summary($target));
    }

    /**
     * Start the next chapter with the family's purchase of `product_id` (call it right after the
     * store purchase; 409 `no_credit` = the purchase has not reached the server yet — retry
     * shortly). 422 `unknown_product`, `not_available` (see GET …/chapters `next.status`),
     * `wrong_pet` (the Idempotency-Key was already used for another pet). A repeat with the same
     * Idempotency-Key answers `already_started`.
     *
     * POST /api/parent/pets/{pet}/chapters/start
     */
    public function start(StartChapterRequest $request, string $pet): JsonResponse
    {
        $target = $this->target($request, $pet);
        if ($target === null || ! $request->user()?->can('buyChallenge', $target)) {
            return response()->json(['message' => 'No such pet in your family.', 'reason' => 'pet_not_found'], 404);
        }

        /** @var User $parent */
        $parent = $request->user();
        try {
            $result = $this->chapters->start($target, $parent, $request->productId(), $request->idempotencyKey());
        } catch (ChapterException $e) {
            return response()->json($e->body(), $e->status);
        }

        return response()->json([
            /** @var 'started'|'already_started' */
            'status' => $result['status'],
            'chapter' => $this->chapters->summary($result['pet']->fresh() ?? $result['pet']),
        ]);
    }

    private function target(Request $request, string $pet): ?Pet
    {
        /** @var User|null $parent */
        $parent = $request->user();
        if ($parent === null || ! $parent->can('viewBilling', User::class)) {
            return null;
        }
        $family = $this->families->familyOf($parent);
        $target = $family !== null ? $this->dashboard->targetPet($family, $pet) : null;

        return $target !== null && $parent->can('manage', $target) ? $target : null;
    }
}
