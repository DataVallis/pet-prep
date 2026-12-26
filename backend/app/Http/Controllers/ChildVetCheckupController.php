<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesChildPet;
use App\Http\Requests\ChildPetRequest;
use App\Http\Requests\CompleteVetCheckupRequest;
use App\Models\User;
use App\Services\VetCheckupService;
use Illuminate\Http\JsonResponse;

/** M6-C05 (CHAPTERS_SPEC §3.4): the vet check-up of chapter 2 »Najstnik«. */
class ChildVetCheckupController extends Controller
{
    use HandlesChildPet;

    public function __construct(private readonly VetCheckupService $checkups) {}

    /**
     * The check-up card; `checkup: null` when the pet has none (not a dog in chapter 2 or 3). `chapter` 3 = the senior check every 14 days (M6-C07b), `visit` of `visits_total`.
     * `status`: upcoming | due | done | missed. `just_ate_until` = the dog ate less than an hour
     * ago — the visit is refused until then.
     *
     * GET /api/child/pet/vet-checkup
     */
    public function show(ChildPetRequest $request): JsonResponse
    {
        return response()->json(['checkup' => $this->checkups->childPayload($this->childPet($request))]);
    }

    /**
     * The visit (first answers count). 422 `not_due` | `already_done` | `pet_away` | `wrong_steps` (answers of another chapter's steps) | `just_ate`
     * (with `wait_until`).
     *
     * POST /api/child/pet/vet-checkup
     */
    public function complete(CompleteVetCheckupRequest $request): JsonResponse
    {
        $pet = $this->childPet($request);
        /** @var User $child */
        $child = $request->user();
        /** @var list<string> $packed */
        $packed = $request->validated('packed');
        /** @var array<string, string> $answers */
        $answers = $request->validated('answers');
        $result = $this->checkups->complete($pet, $child, $packed, $answers);
        if ($result['refusal'] !== null) {
            return response()->json(['message' => 'The vet check-up cannot be done now.', 'reason' => $result['refusal'], 'wait_until' => $result['wait_until']], 422);
        }

        return response()->json([
            /** @var int */
            'points' => $result['checkup']?->points ?? 0,
            'checkup' => $this->checkups->childPayload($pet->fresh() ?? $pet),
        ]);
    }
}
