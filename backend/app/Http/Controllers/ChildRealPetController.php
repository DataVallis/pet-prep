<?php

namespace App\Http\Controllers;

use App\Exceptions\RealPetException;
use App\Models\RealPetTask;
use App\Models\User;
use App\Services\RealPet\RealPetAccess;
use App\Services\RealPet\RealPetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * »Moj pravi ljubljenček« for children (M6-P02, PHASE2_SPEC §6): the family's real pets with
 * today's tasks; the child ticks what it did. No health, weight or other people's names.
 * Admin switch off → `enabled: false` (GET) / 403 `real_pet_unavailable`.
 */
class ChildRealPetController extends Controller
{
    public function __construct(
        private readonly RealPetService $realPets,
        private readonly RealPetAccess $access,
    ) {}

    /** GET /api/child/real-pets */
    public function index(Request $request): JsonResponse
    {
        /** @var User $child */
        $child = $request->user();
        $family = $child->isChild() ? $this->realPets->familyWithAccess($child) : null;

        return response()->json([
            'enabled' => $family !== null,
            // M6-P05: false = the family's subscription is not running (gate on) — ticking is refused.
            'can_tick' => $family !== null && $this->access->canWrite($family),
            'pets' => $family !== null ? $this->realPets->childPayload($family, $child) : [],
        ]);
    }

    /** Tick a task for today (idempotent). POST /api/child/real-pets/{realPet}/tasks/{task}/check */
    public function check(Request $request, string $realPet, string $task): JsonResponse
    {
        return $this->withTask($request, $realPet, $task, fn (RealPetTask $row, User $child) => $this->realPets->check($row, $child));
    }

    /** Take back the child's own tick of today (403 `not_your_check`). DELETE …/tasks/{task}/check */
    public function uncheck(Request $request, string $realPet, string $task): JsonResponse
    {
        return $this->withTask($request, $realPet, $task, fn (RealPetTask $row, User $child) => $this->realPets->uncheck($row, $child));
    }

    /**
     * @param  callable(RealPetTask, User): mixed  $action
     */
    private function withTask(Request $request, string $realPet, string $task, callable $action): JsonResponse
    {
        /** @var User $child */
        $child = $request->user();
        $family = $child->isChild() ? $this->realPets->familyWithAccess($child) : null;
        if ($family === null) {
            return response()->json(['message' => '»My real pet« is not available for your family yet.', 'reason' => 'real_pet_unavailable'], 403);
        }
        // M6-P05: no running subscription (gate on) → read-only for the children too.
        if (! $this->access->canWrite($family)) {
            return RealPetController::subscriptionRequired($this->access->state($family));
        }
        $pet = $this->realPets->findPet($family, $realPet);
        $row = $pet !== null && ctype_digit($task) ? RealPetTask::where('real_pet_id', $pet->id)->whereKey((int) $task)->first() : null;
        if ($row === null) {
            return response()->json(['message' => 'Not found in your family.', 'reason' => 'not_found'], 404);
        }
        try {
            $action($row, $child);
        } catch (RealPetException $e) {
            return response()->json($e->body(), $e->status);
        }

        return response()->json(['enabled' => true, 'pets' => $this->realPets->childPayload($family, $child)]);
    }
}
