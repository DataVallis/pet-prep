<?php

namespace App\Http\Controllers;

use App\Exceptions\RealPetException;
use App\Http\Requests\CompleteRealPetReminderRequest;
use App\Http\Requests\RealPetEntryRequest;
use App\Http\Requests\RealPetReminderRequest;
use App\Http\Requests\RealPetTaskRequest;
use App\Http\Requests\StoreRealPetRequest;
use App\Http\Requests\UpdateRealPetRequest;
use App\Models\Family;
use App\Models\RealPet;
use App\Models\RealPetEntry;
use App\Models\RealPetReminder;
use App\Models\RealPetTask;
use App\Models\User;
use App\Services\RealPet\Assistant\AssistantService;
use App\Services\RealPet\CallMinutesService;
use App\Services\RealPet\RealPetAccess;
use App\Services\RealPet\RealPetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * »Moj pravi ljubljenček« for parents (M6-P02, PHASE2_SPEC §6): the family's real dog or cat —
 * profile, daily tasks, health reminders, weight / walk / health log.
 *
 * Behind the admin switch `real_pet` (default off): off for the family → 403
 * `real_pet_unavailable` (GET /api/parent/real-pets answers `enabled: false` instead). Another
 * family's pet, task, reminder or entry → 404 `not_found`. M6-P05 `access` (RealPetAccess):
 * `preview` (the admin's subscription gate is off — default), `subscribed`, `lapsed` or
 * `subscription_required`; in the last two every write except deleting a real pet answers 403
 * `real_pet_subscription_required` (reads stay — the data is kept, read-only).
 */
class RealPetController extends Controller
{
    public function __construct(
        private readonly RealPetService $realPets,
        private readonly RealPetAccess $access,
        private readonly CallMinutesService $callMinutes,
    ) {}

    /**
     * The family's real pets. `enabled: false` = not offered to this family (admin switch).
     *
     * GET /api/parent/real-pets
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User $parent */
        $parent = $request->user();
        $family = $this->realPets->familyWithAccess($parent);

        return response()->json([
            'enabled' => $family !== null,
            /** @var 'preview'|'subscribed'|'lapsed'|'subscription_required' */
            'access' => $family !== null ? $this->access->state($family) : RealPetAccess::PREVIEW,
            // M6-P05: the family's store subscription (null = none) and the products the app may sell.
            'subscription' => $family !== null ? $this->access->subscriptionPayload($family) : null,
            'products' => RealPetAccess::products(),
            // M6-A01: the AI assistant chat is offered to this family.
            'assistant' => app(AssistantService::class)->enabledFor($family),
            // M6-A05: call minutes left (included until the period ends, bought never expire).
            'calls' => $family !== null ? $this->callMinutes->balance($family) : null,
            'limits' => ['pets' => RealPetService::MAX_PETS, 'tasks' => RealPetService::MAX_TASKS, 'reminders' => RealPetService::MAX_REMINDERS],
            'pets' => $family !== null ? $this->realPets->listPayload($family) : [],
        ]);
    }

    /**
     * Add a real pet (»Dobili smo …«). It starts with the species' preset daily tasks.
     * 422 `too_many_pets` (5), `pet_not_found` (from_pet_id), `invalid_date`.
     *
     * POST /api/parent/real-pets
     */
    public function store(StoreRealPetRequest $request): JsonResponse
    {
        return $this->guarded($request, function (Family $family) use ($request): JsonResponse {
            /** @var array{species: string, name: string, breed_slug?: string|null, breed_name?: string|null, birth_date?: string|null, sex?: string|null, arrived_on?: string|null, from_pet_id?: int|null} $data */
            $data = $request->validated();
            $pet = $this->realPets->create($family, $data);

            return response()->json(['pet' => $this->realPets->detailPayload($pet)], 201);
        });
    }

    /**
     * One real pet in full: today's tasks (who ticked them), streak, reminders with status,
     * weights (last 30), walks (this / last week minutes, last 14), health log (last 20).
     *
     * GET /api/parent/real-pets/{realPet}
     */
    public function show(Request $request, string $realPet): JsonResponse
    {
        return $this->withPet($request, $realPet, fn (RealPet $pet): JsonResponse => response()->json(['pet' => $this->realPets->detailPayload($pet)]));
    }

    /** PATCH /api/parent/real-pets/{realPet} */
    public function update(UpdateRealPetRequest $request, string $realPet): JsonResponse
    {
        return $this->withPet($request, $realPet, function (RealPet $pet) use ($request): JsonResponse {
            $this->realPets->update($pet, $request->validated());

            return response()->json(['pet' => $this->realPets->detailPayload($pet->fresh() ?? $pet)]);
        });
    }

    /**
     * Delete the real pet with everything logged about it (cannot be undone).
     *
     * DELETE /api/parent/real-pets/{realPet}
     */
    public function destroy(Request $request, string $realPet): JsonResponse
    {
        return $this->withPet($request, $realPet, function (RealPet $pet): JsonResponse {
            $this->realPets->delete($pet);

            return response()->json(['deleted' => true]);
        });
    }

    /** POST /api/parent/real-pets/{realPet}/tasks — 422 `too_many_tasks` (12), `title_required`. */
    public function storeTask(RealPetTaskRequest $request, string $realPet): JsonResponse
    {
        return $this->withPet($request, $realPet, function (RealPet $pet) use ($request): JsonResponse {
            $this->realPets->addTask($pet, (string) $request->validated('kind'), $request->validated('title'));

            return response()->json(['pet' => $this->realPets->detailPayload($pet)], 201);
        });
    }

    /** PATCH /api/parent/real-pets/{realPet}/tasks/{task} — rename (`title`; null = the preset name). */
    public function updateTask(RealPetTaskRequest $request, string $realPet, string $task): JsonResponse
    {
        return $this->withTask($request, $realPet, $task, function (RealPet $pet, RealPetTask $row) use ($request): JsonResponse {
            $this->realPets->renameTask($row, $request->validated('title'));

            return response()->json(['pet' => $this->realPets->detailPayload($pet)]);
        });
    }

    /** DELETE /api/parent/real-pets/{realPet}/tasks/{task} */
    public function destroyTask(Request $request, string $realPet, string $task): JsonResponse
    {
        return $this->withTask($request, $realPet, $task, function (RealPet $pet, RealPetTask $row): JsonResponse {
            $this->realPets->deleteTask($row);

            return response()->json(['pet' => $this->realPets->detailPayload($pet)]);
        });
    }

    /** Tick a task for today (idempotent). POST /api/parent/real-pets/{realPet}/tasks/{task}/check */
    public function check(Request $request, string $realPet, string $task): JsonResponse
    {
        return $this->withTask($request, $realPet, $task, function (RealPet $pet, RealPetTask $row) use ($request): JsonResponse {
            /** @var User $parent */
            $parent = $request->user();
            $this->realPets->check($row, $parent);

            return response()->json(['pet' => $this->realPets->detailPayload($pet)]);
        });
    }

    /** Take back today's tick (any tick). DELETE /api/parent/real-pets/{realPet}/tasks/{task}/check */
    public function uncheck(Request $request, string $realPet, string $task): JsonResponse
    {
        return $this->withTask($request, $realPet, $task, function (RealPet $pet, RealPetTask $row) use ($request): JsonResponse {
            /** @var User $parent */
            $parent = $request->user();
            $this->realPets->uncheck($row, $parent);

            return response()->json(['pet' => $this->realPets->detailPayload($pet)]);
        });
    }

    /** POST /api/parent/real-pets/{realPet}/reminders — 422 `too_many_reminders` (30), `title_required`. */
    public function storeReminder(RealPetReminderRequest $request, string $realPet): JsonResponse
    {
        return $this->withPet($request, $realPet, function (RealPet $pet) use ($request): JsonResponse {
            /** @var array{kind: string, title?: string|null, next_due_on?: string|null, repeat_days?: int|null, note?: string|null} $data */
            $data = $request->validated();
            $this->realPets->addReminder($pet, $data);

            return response()->json(['pet' => $this->realPets->detailPayload($pet)], 201);
        });
    }

    /** PATCH /api/parent/real-pets/{realPet}/reminders/{reminder} */
    public function updateReminder(RealPetReminderRequest $request, string $realPet, string $reminder): JsonResponse
    {
        return $this->withReminder($request, $realPet, $reminder, function (RealPet $pet, RealPetReminder $row) use ($request): JsonResponse {
            $this->realPets->updateReminder($row, $request->validated());

            return response()->json(['pet' => $this->realPets->detailPayload($pet)]);
        });
    }

    /** DELETE /api/parent/real-pets/{realPet}/reminders/{reminder} */
    public function destroyReminder(Request $request, string $realPet, string $reminder): JsonResponse
    {
        return $this->withReminder($request, $realPet, $reminder, function (RealPet $pet, RealPetReminder $row): JsonResponse {
            $this->realPets->deleteReminder($row);

            return response()->json(['pet' => $this->realPets->detailPayload($pet)]);
        });
    }

    /**
     * Mark done: a health log entry; a repeating reminder moves to done date + repeat_days.
     *
     * POST /api/parent/real-pets/{realPet}/reminders/{reminder}/done
     */
    public function completeReminder(CompleteRealPetReminderRequest $request, string $realPet, string $reminder): JsonResponse
    {
        return $this->withReminder($request, $realPet, $reminder, function (RealPet $pet, RealPetReminder $row) use ($request): JsonResponse {
            /** @var User $parent */
            $parent = $request->user();
            $this->realPets->completeReminder($row, $parent, $request->validated('on_date'), $request->validated('note'));

            return response()->json(['pet' => $this->realPets->detailPayload($pet)]);
        });
    }

    /** POST /api/parent/real-pets/{realPet}/entries — 422 `too_many_entries` (20 per type and day), `invalid_date`. */
    public function storeEntry(RealPetEntryRequest $request, string $realPet): JsonResponse
    {
        return $this->withPet($request, $realPet, function (RealPet $pet) use ($request): JsonResponse {
            /** @var User $parent */
            $parent = $request->user();
            /** @var array{type: string, on_date?: string|null, weight_grams?: int|null, minutes?: int|null, kind?: string|null, title?: string|null, note?: string|null} $data */
            $data = $request->validated();
            $this->realPets->addEntry($pet, $parent, $data);

            return response()->json(['pet' => $this->realPets->detailPayload($pet)], 201);
        });
    }

    /** DELETE /api/parent/real-pets/{realPet}/entries/{entry} */
    public function destroyEntry(Request $request, string $realPet, string $entry): JsonResponse
    {
        return $this->withPet($request, $realPet, function (RealPet $pet) use ($entry): JsonResponse {
            $row = ctype_digit($entry) ? RealPetEntry::where('real_pet_id', $pet->id)->whereKey((int) $entry)->first() : null;
            if ($row === null) {
                return self::notFound();
            }
            $this->realPets->deleteEntry($row);

            return response()->json(['pet' => $this->realPets->detailPayload($pet)]);
        });
    }

    /**
     * @param  callable(Family): JsonResponse  $action
     */
    private function guarded(Request $request, callable $action): JsonResponse
    {
        /** @var User|null $parent */
        $parent = $request->user();
        if ($parent === null || ! $parent->isParent()) {
            return response()->json(['message' => 'Parents only.', 'reason' => 'forbidden'], 403);
        }
        $family = $this->realPets->familyWithAccess($parent);
        if ($family === null) {
            return response()->json(['message' => '»My real pet« is not available for your family yet.', 'reason' => 'real_pet_unavailable'], 403);
        }
        // M6-P05: without a running subscription (when the gate is on) the data is read-only;
        // deleting a real pet is never gated.
        if (! $request->isMethod('GET') && $request->route()?->getActionMethod() !== 'destroy' && ! $this->access->canWrite($family)) {
            return self::subscriptionRequired($this->access->state($family));
        }
        try {
            return $action($family);
        } catch (RealPetException $e) {
            return response()->json($e->body(), $e->status);
        }
    }

    /**
     * @param  callable(RealPet): JsonResponse  $action
     */
    private function withPet(Request $request, string $realPet, callable $action): JsonResponse
    {
        return $this->guarded($request, function (Family $family) use ($realPet, $action): JsonResponse {
            $pet = $this->realPets->findPet($family, $realPet);

            return $pet === null ? self::notFound() : $action($pet);
        });
    }

    /**
     * @param  callable(RealPet, RealPetTask): JsonResponse  $action
     */
    private function withTask(Request $request, string $realPet, string $task, callable $action): JsonResponse
    {
        return $this->withPet($request, $realPet, function (RealPet $pet) use ($task, $action): JsonResponse {
            $row = ctype_digit($task) ? RealPetTask::where('real_pet_id', $pet->id)->whereKey((int) $task)->first() : null;

            return $row === null ? self::notFound() : $action($pet, $row);
        });
    }

    /**
     * @param  callable(RealPet, RealPetReminder): JsonResponse  $action
     */
    private function withReminder(Request $request, string $realPet, string $reminder, callable $action): JsonResponse
    {
        return $this->withPet($request, $realPet, function (RealPet $pet) use ($reminder, $action): JsonResponse {
            $row = ctype_digit($reminder) ? RealPetReminder::where('real_pet_id', $pet->id)->whereKey((int) $reminder)->first() : null;

            return $row === null ? self::notFound() : $action($pet, $row);
        });
    }

    public static function subscriptionRequired(string $access): JsonResponse
    {
        return response()->json([
            'message' => 'A »My real pet« subscription is needed to change this.',
            'reason' => 'real_pet_subscription_required',
            'access' => $access,
        ], 403);
    }

    private static function notFound(): JsonResponse
    {
        return response()->json(['message' => 'Not found in your family.', 'reason' => 'not_found'], 404);
    }
}
