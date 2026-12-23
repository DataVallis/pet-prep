<?php

namespace App\Http\Controllers;

use App\Http\Requests\PlanHolidayRequest;
use App\Models\Pet;
use App\Models\User;
use App\Services\FamilyDashboardService;
use App\Services\FamilyService;
use App\Services\HolidayCareService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * M6-N03 (PRODUCT_SPEC §14.3): the parent announces a holiday with a pet-sitter. Parents of the
 * pet's family only; another family's pet → 404 `pet_not_found`.
 */
class ParentHolidayController extends Controller
{
    public function __construct(
        private readonly FamilyService $families,
        private readonly FamilyDashboardService $dashboard,
        private readonly HolidayCareService $holidays,
    ) {}

    /**
     * The planned / running holiday and what can be planned.
     *
     * GET /api/parent/pets/{pet}/holiday
     */
    public function show(Request $request, string $pet): JsonResponse
    {
        $target = $this->target($request, $pet);

        return $target === null ? $this->notFound() : response()->json($this->holidays->parentPayload($target));
    }

    /**
     * Announce a holiday (from tomorrow; 422 `not_available` | `pet_not_playing` | `already_planned` |
     * `bad_dates` | `too_many_days`).
     *
     * POST /api/parent/pets/{pet}/holiday
     */
    public function store(PlanHolidayRequest $request, string $pet): JsonResponse
    {
        $target = $this->target($request, $pet);
        if ($target === null) {
            return $this->notFound();
        }
        /** @var User $parent */
        $parent = $request->user();
        $refusal = $this->holidays->plan($target, $parent, $request->string('starts_on')->toString(), $request->string('ends_on')->toString());
        if ($refusal !== null) {
            return response()->json(['message' => 'The holiday cannot be planned.', 'reason' => $refusal], 422);
        }

        return response()->json($this->holidays->parentPayload($target));
    }

    /**
     * Cancel the planned holiday, or end the running one now (the pet plays again). Idempotent.
     *
     * DELETE /api/parent/pets/{pet}/holiday
     */
    public function destroy(Request $request, string $pet): JsonResponse
    {
        $target = $this->target($request, $pet);
        if ($target === null) {
            return $this->notFound();
        }
        $this->holidays->cancel($target);

        return response()->json($this->holidays->parentPayload($target->refresh()));
    }

    private function notFound(): JsonResponse
    {
        return response()->json(['message' => 'No such pet in your family.', 'reason' => 'pet_not_found'], 404);
    }

    private function target(Request $request, string $pet): ?Pet
    {
        /** @var User|null $parent */
        $parent = $request->user();
        if ($parent === null || ! $parent->can('manageFamily', User::class)) {
            return null;
        }
        $family = $this->families->familyOf($parent);
        $target = $family !== null ? $this->dashboard->targetPet($family, $pet) : null;

        return $target !== null && $parent->can('manage', $target) ? $target : null;
    }
}
