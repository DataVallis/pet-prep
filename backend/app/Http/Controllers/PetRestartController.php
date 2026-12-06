<?php

namespace App\Http\Controllers;

use App\Exceptions\FamilyException;
use App\Http\Requests\StartNewPetRequest;
use App\Http\Resources\PairedPetResource;
use App\Services\PetRestartService;
use Illuminate\Http\JsonResponse;

class PetRestartController extends Controller
{
    public function __construct(
        private readonly PetRestartService $restarts,
    ) {}

    /**
     * New pet after game over (M2-07, PRODUCT_SPEC §7 »Po game overu«).
     *
     * For a child whose pet went to the shelter (game over) and who has no active
     * pet: creates the child's new pet — unborn, the child signs a new contract in
     * the app they are already signed in to (no PIN) — or, with `pet_id`, makes the
     * child a caretaker of another active pet of the family. The free breed (mutt /
     * domestic cat) is the free »Breed Downgrade«; a paid breed is a new 12-week
     * challenge that waits for a new purchase (PAYMENTS_SPEC P7). The game-over pet
     * stays in the shelter.
     *
     * Errors (`reason`): 404 `child_not_found`; 409 `child_has_active_pet`, `no_game_over`;
     * 422 `pet_not_joinable`, `app_update_required` (the child's app can't show this
     * species), `breed_locked`, `breed_species_mismatch`, `species_unavailable`,
     * `colour_invalid`, `challenge_requires_paid_breed`.
     *
     * POST /api/parent/children/{child}/new-pet
     */
    public function store(StartNewPetRequest $request, string $child): JsonResponse
    {
        try {
            $result = $this->restarts->start(
                $request->user(), $child, $request->joinPetId(), $request->petProfile(), $request->plan(), $request->planChosen(),
            );
        } catch (FamilyException $e) {
            return response()->json(['message' => $e->getMessage(), 'reason' => $e->reason], $e->status);
        }

        return response()->json([
            'child_id' => $result['child']->id,
            /** @var 'new_pet'|'join_pet' */
            'mode' => $result['joined_existing'] ? 'join_pet' : 'new_pet',
            'previous_pet_id' => $result['previous_pet_id'],
            'pet' => new PairedPetResource($result['pet'], $result['child']),
        ], 201);
    }
}
