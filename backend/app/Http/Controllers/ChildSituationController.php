<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesChildPet;
use App\Http\Requests\ChildPetRequest;
use App\Http\Requests\SituationAnswerRequest;
use App\Models\User;
use App\Services\SituationService;
use Illuminate\Http\JsonResponse;

/**
 * M6-N02 (PRODUCT_SPEC §14.2): the child's surprise situation. Rules in SituationService; no game
 * state changes, so no `state` in the body.
 */
class ChildSituationController extends Controller
{
    use HandlesChildPet;

    public function __construct(private readonly SituationService $situations) {}

    /**
     * The open situation, or `situation: null` (nothing due, switched off, the pet sleeps, a lock).
     * The right option is not in the body.
     *
     * GET /api/child/pet/situation
     */
    public function show(ChildPetRequest $request): JsonResponse
    {
        /** @var User $child */
        $child = $request->user();

        return response()->json(['situation' => $this->situations->current($this->childPet($request), $child)]);
    }

    /**
     * Answer it (once). 422 `situation_not_open` = unknown or already answered.
     *
     * POST /api/child/pet/situation/answer
     */
    public function answer(SituationAnswerRequest $request): JsonResponse
    {
        $pet = $this->childPet($request);
        /** @var User $child */
        $child = $request->user();
        $result = $this->situations->answer($pet, $child, $request->integer('id'), $request->integer('option'));

        if ($result === null) {
            return response()->json(['message' => 'This situation is not open.', 'reason' => 'situation_not_open'], 422);
        }

        return response()->json(['result' => $result]);
    }
}
