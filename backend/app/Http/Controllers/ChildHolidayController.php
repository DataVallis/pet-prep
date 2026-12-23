<?php

namespace App\Http\Controllers;

use App\Enums\HolidaySitter;
use App\Http\Controllers\Concerns\HandlesChildPet;
use App\Http\Requests\ChildPetRequest;
use App\Http\Requests\PrepareHolidayRequest;
use App\Models\User;
use App\Services\HolidayCareService;
use Illuminate\Http\JsonResponse;

/** M6-N03 (PRODUCT_SPEC §14.3): the child sees the holiday and prepares the pet's care. */
class ChildHolidayController extends Controller
{
    use HandlesChildPet;

    public function __construct(private readonly HolidayCareService $holidays) {}

    /**
     * The planned / running holiday, or one that ended within the last day; else `holiday: null`.
     * Also answers while the pet is locked (the lock screen says who looks after it).
     *
     * GET /api/child/pet/holiday
     */
    public function show(ChildPetRequest $request): JsonResponse
    {
        return response()->json(['holiday' => $this->holidays->childPayload($this->childPet($request))]);
    }

    /**
     * Pick the sitter and pack the bag, until the holiday starts. 422 `no_holiday` | `bag_incomplete`.
     *
     * POST /api/child/pet/holiday/prepare
     */
    public function prepare(PrepareHolidayRequest $request): JsonResponse
    {
        $pet = $this->childPet($request);
        /** @var User $child */
        $child = $request->user();
        /** @var list<string> $packed */
        $packed = $request->validated('packed');
        $refusal = $this->holidays->prepare($pet, $child, HolidaySitter::from($request->string('sitter')->toString()), $packed);
        if ($refusal !== null) {
            return response()->json(['message' => 'The care cannot be prepared.', 'reason' => $refusal], 422);
        }

        return response()->json(['holiday' => $this->holidays->childPayload($pet)]);
    }
}
