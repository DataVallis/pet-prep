<?php

namespace App\Http\Controllers;

use App\Enums\PetLockReason;
use App\Http\Controllers\Concerns\HandlesChildPet;
use App\Http\Requests\ChildPetRequest;
use App\Http\Requests\RecoveryDoseRequest;
use App\Http\Requests\RecoveryLessonAnswerRequest;
use App\Http\Resources\ChildPetStateResource;
use App\Models\Pet;
use App\Models\User;
use App\Services\VetRecoveryService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Recovery after an illness (M6-V01, VET_RECOVERY_SPEC): the vet lesson
 * (quiz — also while the pet is at the vet) and the medicine doses. Rules in
 * VetRecoveryService. Every body carries `state` like the other child actions.
 *
 *  - 422 `lesson_not_available` | `lesson_passed` | `lesson_no_attempts` |
 *    `lesson_too_soon` (+ next_allowed_at) | `lesson_not_started` |
 *    `lesson_answers_invalid` | `medicine_not_due` (+ next_allowed_at) |
 *    `medicine_wrong_form`
 *  - 423 game over / inactive (lesson and dose), hard stop / payment / contract / ill (dose)
 */
class ChildRecoveryController extends Controller
{
    use HandlesChildPet;

    public function __construct(private readonly VetRecoveryService $recoveries) {}

    /**
     * Start (or resume) a vet lesson attempt: 5 questions with shuffled options.
     *
     * POST /api/child/pet/recovery/lesson/start
     */
    public function startLesson(ChildPetRequest $request): JsonResponse
    {
        $pet = $this->childPet($request);
        if ($locked = $this->lessonLock($pet)) {
            return $this->lockedResponse($pet, $request, $locked);
        }
        /** @var User $child */
        $child = $request->user();
        $r = $this->recoveries->startLesson($pet, $child);

        return $r['ok']
            ? $this->ok($pet, $request, ['lesson' => $r['attempt']])
            : $this->refused($pet, $request, $r['reason'], $r['next_allowed_at'] ?? null);
    }

    /**
     * Answer the running attempt. `passed` (all correct) = 3 points back.
     *
     * POST /api/child/pet/recovery/lesson/answer
     */
    public function answerLesson(RecoveryLessonAnswerRequest $request): JsonResponse
    {
        $pet = $this->childPet($request);
        if ($locked = $this->lessonLock($pet)) {
            return $this->lockedResponse($pet, $request, $locked);
        }
        /** @var User $child */
        $child = $request->user();
        $r = $this->recoveries->answerLesson($pet, $child, $request->answers());

        return $r['ok']
            ? $this->ok($pet, $request, ['result' => $r['result']])
            : $this->refused($pet, $request, $r['reason']);
    }

    /**
     * Give the open medicine dose (the give interaction ran in the app).
     *
     * POST /api/child/pet/recovery/dose
     */
    public function dose(RecoveryDoseRequest $request): JsonResponse
    {
        $pet = $this->childPet($request);
        /** @var User $child */
        $child = $request->user();
        if ($locked = $pet->actionLockReasonFor($child)) {
            return $this->lockedResponse($pet, $request, $locked);
        }
        $r = $this->recoveries->giveDose($pet, $child, $request->form());

        return $r['ok']
            ? $this->ok($pet, $request, [])
            : $this->refused($pet, $request, $r['reason'], $r['next_allowed_at'] ?? null);
    }

    private function lessonLock(Pet $pet): ?PetLockReason
    {
        return match (true) {
            (bool) $pet->is_game_over => PetLockReason::GameOver,
            ! $pet->is_active => PetLockReason::Inactive,
            default => null,
        };
    }

    /** @param  array<string, mixed>  $extra */
    private function ok(Pet $pet, Request $request, array $extra): JsonResponse
    {
        return response()->json(['status' => 'accepted'] + $extra + ['state' => (new ChildPetStateResource($pet->refresh()))->toArray($request)]);
    }

    private function refused(Pet $pet, Request $request, string $reason, ?\DateTimeInterface $next = null): JsonResponse
    {
        return response()->json([
            'message' => 'Not possible right now.',
            'status' => 'refused',
            'reason' => $reason,
            'next_allowed_at' => $next === null ? null : CarbonImmutable::instance($next)->setTimezone($pet->effectiveTimezone())->toIso8601String(),
            'state' => (new ChildPetStateResource($pet->refresh()))->toArray($request),
        ], 422);
    }

    private function lockedResponse(Pet $pet, Request $request, PetLockReason $reason): JsonResponse
    {
        $state = (new ChildPetStateResource($pet->refresh()))->toArray($request);

        return response()->json([
            'message' => 'The pet is locked right now.',
            'status' => 'locked',
            'reason' => $reason->value,
            'locked_until' => $state['lock']['until'],
            'state' => $state,
        ], 423);
    }
}
