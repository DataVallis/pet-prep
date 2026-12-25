<?php

namespace App\Services\RealPet;

use App\Exceptions\RealPetException;
use App\Models\Family;
use App\Models\Pet;
use App\Models\RealPet;
use App\Models\RealPetEntry;
use App\Models\RealPetReminder;
use App\Models\RealPetTask;
use App\Models\RealPetTaskCheck;
use App\Models\User;
use App\Services\AppSettingsService;
use App\Services\FamilyService;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * »Moj pravi ljubljenček« (M6-P02, PHASE2_SPEC §6): the family's real dog or cat — profile,
 * daily tasks (children and parents tick them once per family day), health reminders and a log
 * (weight, walks, done health items).
 *
 * Rules (PHASE2_SPEC §6, Claude's draft 2026-12-13, David may change them):
 *  - Behind the admin switch `real_pet` (off | test families | everyone, default off). While
 *    the subscription is not sold the area is a free preview (`access: preview`).
 *  - Family-wide wall-clock rule → the FAMILY zone (a real pet has no game pet's own zone).
 *  - Limits: 5 real pets per family, 12 tasks and 30 reminders per pet, 20 log entries per pet,
 *    type and day; dates from 2000-01-01 up to today (family zone).
 *  - Streak = consecutive family days on which every task the pet has now was ticked; today
 *    counts once it is complete (a gentle number, never a punishment).
 *  - Parents manage everything; a child may only tick / untick (only its own tick).
 */
class RealPetService
{
    public const MAX_PETS = 5;

    public const MAX_TASKS = 12;

    public const MAX_REMINDERS = 30;

    public const MAX_ENTRIES_PER_DAY = 20;

    public const EARLIEST_DATE = '2000-01-01';

    /** @var array<string, list<string>> preset daily tasks a new real pet starts with */
    public const DEFAULT_TASKS = [
        'dog' => ['walk_morning', 'feed_morning', 'water', 'walk_evening', 'feed_evening'],
        'cat' => ['feed_morning', 'water', 'litter', 'play', 'feed_evening'],
    ];

    /** @var list<string> */
    public const TASK_KINDS = ['walk_morning', 'walk_evening', 'feed_morning', 'feed_evening', 'water', 'litter', 'play', 'brush', 'custom'];

    /** @var list<string> */
    public const REMINDER_KINDS = ['vaccination', 'parasites', 'vet_check', 'medication', 'grooming', 'other'];

    public function __construct(
        private readonly FamilyService $families,
        private readonly AppSettingsService $settings,
    ) {}

    /** The user's family when the switch is on for it, else null. */
    public function familyWithAccess(User $user): ?Family
    {
        $family = $this->families->familyOf($user);

        return $family !== null && $this->settings->realPetEnabledForFamily($family) ? $family : null;
    }

    public function enabledFor(User $user): bool
    {
        return $this->familyWithAccess($user) !== null;
    }

    public function today(Family $family): CarbonImmutable
    {
        return CarbonImmutable::now($family->timezone)->startOfDay();
    }

    public function findPet(Family $family, int|string $id): ?RealPet
    {
        return ctype_digit((string) $id)
            ? RealPet::where('family_id', $family->id)->whereKey((int) $id)->first()
            : null;
    }

    /**
     * @param  array{species: string, name: string, breed_slug?: string|null, breed_name?: string|null, birth_date?: string|null, sex?: string|null, arrived_on?: string|null, from_pet_id?: int|null}  $data
     *
     * @throws RealPetException
     */
    public function create(Family $family, array $data): RealPet
    {
        return DB::transaction(function () use ($family, $data): RealPet {
            Family::whereKey($family->id)->lockForUpdate()->first();
            if (RealPet::where('family_id', $family->id)->count() >= self::MAX_PETS) {
                throw new RealPetException('too_many_pets', 'A family can add up to '.self::MAX_PETS.' real pets.');
            }
            $fromPet = $data['from_pet_id'] ?? null;
            if ($fromPet !== null && ! Pet::whereKey($fromPet)->where('family_id', $family->id)->exists()) {
                throw new RealPetException('pet_not_found', 'No such virtual pet in your family.');
            }
            $this->assertDates($family, $data);

            $pet = RealPet::create([
                'family_id' => $family->id,
                'species' => $data['species'],
                'name' => trim($data['name']),
                'breed_slug' => $data['breed_slug'] ?? null,
                'breed_name' => self::clean($data['breed_name'] ?? null),
                'birth_date' => $data['birth_date'] ?? null,
                'sex' => $data['sex'] ?? null,
                'arrived_on' => $data['arrived_on'] ?? $this->today($family)->toDateString(),
                'from_pet_id' => $fromPet,
            ]);
            foreach (self::DEFAULT_TASKS[$pet->species] ?? [] as $i => $kind) {
                RealPetTask::create(['real_pet_id' => $pet->id, 'kind' => $kind, 'position' => $i]);
            }

            return $pet;
        });
    }

    /**
     * @param  array<string, mixed>  $data  validated fields of UpdateRealPetRequest (only the sent ones)
     *
     * @throws RealPetException
     */
    public function update(RealPet $pet, array $data): RealPet
    {
        $this->assertDates($pet->family, $data);
        if (array_key_exists('name', $data)) {
            $data['name'] = trim((string) $data['name']);
        }
        if (array_key_exists('breed_name', $data)) {
            $data['breed_name'] = self::clean($data['breed_name']);
        }
        foreach (array_intersect(['vet_name', 'vet_phone'], array_keys($data)) as $field) {
            $data[$field] = self::clean($data[$field]);
        }
        $pet->fill(array_intersect_key($data, array_flip(['name', 'breed_slug', 'breed_name', 'birth_date', 'sex', 'arrived_on', 'reminders_enabled', 'vet_name', 'vet_phone'])))->save();

        return $pet;
    }

    public function delete(RealPet $pet): void
    {
        DB::transaction(function () use ($pet): void {
            // Explicit (the FKs cascade too): entries, reminders, task checks, tasks, the pet.
            RealPetEntry::where('real_pet_id', $pet->id)->delete();
            RealPetReminder::where('real_pet_id', $pet->id)->delete();
            RealPetTaskCheck::whereIn('task_id', RealPetTask::where('real_pet_id', $pet->id)->select('id'))->delete();
            RealPetTask::where('real_pet_id', $pet->id)->delete();
            $pet->delete();
        });
    }

    /** @throws RealPetException */
    public function addTask(RealPet $pet, string $kind, ?string $title): RealPetTask
    {
        $title = self::clean($title);
        if ($kind === 'custom' && $title === null) {
            throw new RealPetException('title_required', 'A custom task needs a title.');
        }

        return DB::transaction(function () use ($pet, $kind, $title): RealPetTask {
            RealPet::whereKey($pet->id)->lockForUpdate()->first();
            $count = RealPetTask::where('real_pet_id', $pet->id)->count();
            if ($count >= self::MAX_TASKS) {
                throw new RealPetException('too_many_tasks', 'A pet can have up to '.self::MAX_TASKS.' daily tasks.');
            }
            $position = (int) RealPetTask::where('real_pet_id', $pet->id)->max('position') + 1;

            return RealPetTask::create(['real_pet_id' => $pet->id, 'kind' => $kind, 'title' => $title, 'position' => $count === 0 ? 0 : $position]);
        });
    }

    /** @throws RealPetException */
    public function renameTask(RealPetTask $task, ?string $title): RealPetTask
    {
        $title = self::clean($title);
        if ($task->kind === 'custom' && $title === null) {
            throw new RealPetException('title_required', 'A custom task needs a title.');
        }
        $task->title = $title;
        $task->save();

        return $task;
    }

    public function deleteTask(RealPetTask $task): void
    {
        $task->delete();
    }

    /** Tick the task for today (family day). Idempotent: an existing tick stays as it is. */
    public function check(RealPetTask $task, User $actor): RealPetTaskCheck
    {
        $family = $task->realPet->family;
        $today = $this->today($family)->toDateString();
        $existing = RealPetTaskCheck::where('task_id', $task->id)->whereDate('local_date', $today)->first();
        if ($existing !== null) {
            return $existing;
        }
        try {
            return RealPetTaskCheck::create(['task_id' => $task->id, 'local_date' => $today, 'user_id' => $actor->id, 'checked_at' => now()]);
        } catch (UniqueConstraintViolationException) {
            // A parallel tick of the same task won.
            return RealPetTaskCheck::where('task_id', $task->id)->whereDate('local_date', $today)->firstOrFail();
        }
    }

    /**
     * Untick today's tick. A child may only take back its own tick.
     *
     * @throws RealPetException
     */
    public function uncheck(RealPetTask $task, User $actor): void
    {
        $today = $this->today($task->realPet->family)->toDateString();
        $check = RealPetTaskCheck::where('task_id', $task->id)->whereDate('local_date', $today)->first();
        if ($check === null) {
            return;
        }
        if ($actor->isChild() && $check->user_id !== $actor->id) {
            throw new RealPetException('not_your_check', 'Only the one who ticked it (or a parent) can take it back.', 403);
        }
        $check->delete();
    }

    /**
     * @param  array{kind: string, title?: string|null, next_due_on?: string|null, repeat_days?: int|null, note?: string|null}  $data
     *
     * @throws RealPetException
     */
    public function addReminder(RealPet $pet, array $data): RealPetReminder
    {
        $data['title'] = self::clean($data['title'] ?? null);
        if ($data['kind'] === 'other' && $data['title'] === null) {
            throw new RealPetException('title_required', 'A reminder of kind »other« needs a title.');
        }

        return DB::transaction(function () use ($pet, $data): RealPetReminder {
            RealPet::whereKey($pet->id)->lockForUpdate()->first();
            if (RealPetReminder::where('real_pet_id', $pet->id)->count() >= self::MAX_REMINDERS) {
                throw new RealPetException('too_many_reminders', 'A pet can have up to '.self::MAX_REMINDERS.' reminders.');
            }

            return RealPetReminder::create([
                'real_pet_id' => $pet->id,
                'kind' => $data['kind'],
                'title' => $data['title'],
                'next_due_on' => $data['next_due_on'] ?? null,
                'repeat_days' => $data['repeat_days'] ?? null,
                'note' => self::clean($data['note'] ?? null),
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data  validated fields (only the sent ones)
     *
     * @throws RealPetException
     */
    public function updateReminder(RealPetReminder $reminder, array $data): RealPetReminder
    {
        foreach (['title', 'note'] as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = self::clean($data[$field]);
            }
        }
        $reminder->fill(array_intersect_key($data, array_flip(['kind', 'title', 'next_due_on', 'repeat_days', 'note'])));
        if ($reminder->kind === 'other' && $reminder->title === null) {
            throw new RealPetException('title_required', 'A reminder of kind »other« needs a title.');
        }
        $reminder->save();

        return $reminder;
    }

    public function deleteReminder(RealPetReminder $reminder): void
    {
        $reminder->delete();
    }

    /**
     * Mark a reminder done: a `health` log entry, then `next_due_on` = done date + `repeat_days`
     * (or empty when it does not repeat).
     *
     * @throws RealPetException
     */
    public function completeReminder(RealPetReminder $reminder, User $actor, ?string $onDate, ?string $note): RealPetEntry
    {
        $family = $reminder->realPet->family;
        $date = $onDate ?? $this->today($family)->toDateString();
        $this->assertDate($family, $date, 'on_date');

        return DB::transaction(function () use ($reminder, $actor, $date, $note): RealPetEntry {
            $this->assertEntryRoom($reminder->real_pet_id, 'health', $date);
            $entry = RealPetEntry::create([
                'real_pet_id' => $reminder->real_pet_id,
                'type' => 'health',
                'on_date' => $date,
                'reminder_id' => $reminder->id,
                'kind' => $reminder->kind,
                'title' => $reminder->title,
                'note' => self::clean($note),
                'user_id' => $actor->id,
            ]);
            $reminder->next_due_on = $reminder->repeat_days !== null
                ? CarbonImmutable::parse($date)->addDays($reminder->repeat_days)
                : null;
            $reminder->save();

            return $entry;
        });
    }

    /**
     * @param  array{type: string, on_date?: string|null, weight_grams?: int|null, minutes?: int|null, kind?: string|null, title?: string|null, note?: string|null}  $data
     *
     * @throws RealPetException
     */
    public function addEntry(RealPet $pet, User $actor, array $data): RealPetEntry
    {
        $date = $data['on_date'] ?? $this->today($pet->family)->toDateString();
        $this->assertDate($pet->family, $date, 'on_date');
        $type = $data['type'];
        $title = self::clean($data['title'] ?? null);
        if ($type === 'health' && ($data['kind'] ?? null) === 'other' && $title === null) {
            throw new RealPetException('title_required', 'A health entry of kind »other« needs a title.');
        }

        return DB::transaction(function () use ($pet, $actor, $data, $date, $type, $title): RealPetEntry {
            RealPet::whereKey($pet->id)->lockForUpdate()->first();
            $this->assertEntryRoom($pet->id, $type, $date);

            return RealPetEntry::create([
                'real_pet_id' => $pet->id,
                'type' => $type,
                'on_date' => $date,
                'weight_grams' => $type === 'weight' ? $data['weight_grams'] : null,
                'minutes' => $type === 'walk' ? $data['minutes'] : null,
                'kind' => $type === 'health' ? ($data['kind'] ?? 'vet_check') : null,
                'title' => $type === 'health' ? $title : null,
                'note' => self::clean($data['note'] ?? null),
                'user_id' => $actor->id,
            ]);
        });
    }

    public function deleteEntry(RealPetEntry $entry): void
    {
        $entry->delete();
    }

    /**
     * The family's real pets for the list (parent and child).
     *
     * @return list<array<string, mixed>>
     */
    public function listPayload(Family $family): array
    {
        $today = $this->today($family);

        return RealPet::where('family_id', $family->id)->orderBy('id')->get()
            ->map(function (RealPet $pet) use ($today): array {
                $tasks = $pet->tasks()->pluck('id');
                $done = RealPetTaskCheck::whereIn('task_id', $tasks)->whereDate('local_date', $today->toDateString())->count();

                return $this->profile($pet) + [
                    'tasks_total' => $tasks->count(),
                    'tasks_done_today' => $done,
                    'streak_days' => $this->streak($pet, $today),
                    'reminders_due' => RealPetReminder::where('real_pet_id', $pet->id)
                        ->whereNotNull('next_due_on')->whereDate('next_due_on', '<=', $today->toDateString())->count(),
                ];
            })->values()->all();
    }

    /**
     * The real pet in full, for a parent.
     *
     * @return array<string, mixed>
     */
    public function detailPayload(RealPet $pet): array
    {
        $today = $this->today($pet->family);
        $weekStart = $today->startOfWeek();
        $entries = fn (string $type, int $limit) => RealPetEntry::with('user:id,name,role')
            ->where('real_pet_id', $pet->id)->where('type', $type)
            ->orderByDesc('on_date')->orderByDesc('id')->limit($limit)->get();
        $minutes = fn (CarbonImmutable $from, CarbonImmutable $to): int => (int) RealPetEntry::where('real_pet_id', $pet->id)
            ->where('type', 'walk')->whereDate('on_date', '>=', $from->toDateString())->whereDate('on_date', '<=', $to->toDateString())
            ->sum('minutes');

        return $this->profile($pet) + [
            'today' => $today->toDateString(),
            'tasks' => $this->tasksPayload($pet, $today, null),
            'streak_days' => $this->streak($pet, $today),
            'reminders' => RealPetReminder::where('real_pet_id', $pet->id)
                ->orderByRaw('next_due_on IS NULL')->orderBy('next_due_on')->orderBy('id')->get()
                ->map(fn (RealPetReminder $r): array => [
                    'id' => $r->id,
                    'kind' => $r->kind,
                    'title' => $r->title,
                    'next_due_on' => $r->next_due_on?->toDateString(),
                    'repeat_days' => $r->repeat_days,
                    'note' => $r->note,
                    'status' => self::reminderStatus($r, $today),
                ])->values()->all(),
            'weights' => $entries('weight', 30)->map(fn (RealPetEntry $e): array => $this->entryPayload($e))->values()->all(),
            'walks' => [
                'this_week_minutes' => $minutes($weekStart, $today),
                'last_week_minutes' => $minutes($weekStart->subWeek(), $weekStart->subDay()),
                'recent' => $entries('walk', 14)->map(fn (RealPetEntry $e): array => $this->entryPayload($e))->values()->all(),
            ],
            'health_log' => $entries('health', 20)->map(fn (RealPetEntry $e): array => $this->entryPayload($e))->values()->all(),
        ];
    }

    /**
     * The child's view: today's tasks (done / ticked by me), no names, no health or weight data.
     *
     * @return list<array<string, mixed>>
     */
    public function childPayload(Family $family, User $child): array
    {
        $today = $this->today($family);

        return RealPet::where('family_id', $family->id)->orderBy('id')->get()
            ->map(fn (RealPet $pet): array => [
                'id' => $pet->id,
                'name' => $pet->name,
                'species' => $pet->species,
                'today' => $today->toDateString(),
                'tasks' => $this->tasksPayload($pet, $today, $child),
                'streak_days' => $this->streak($pet, $today),
            ])->values()->all();
    }

    /**
     * Everything stored about the family's real pets, for the data export (GDPR art. 15 / 20).
     *
     * @return list<array<string, mixed>>
     */
    public function exportFor(Family $family): array
    {
        return RealPet::where('family_id', $family->id)->orderBy('id')->get()
            ->map(fn (RealPet $pet): array => $this->profile($pet) + [
                'created_at' => $pet->created_at?->toIso8601String(),
                'tasks' => RealPetTask::where('real_pet_id', $pet->id)->orderBy('position')->orderBy('id')->get()
                    ->map(fn (RealPetTask $t): array => [
                        'kind' => $t->kind,
                        'title' => $t->title,
                        'done_on' => RealPetTaskCheck::where('task_id', $t->id)->orderBy('local_date')->get()
                            ->map(fn (RealPetTaskCheck $c): array => ['date' => $c->local_date->toDateString(), 'user_id' => $c->user_id])->values()->all(),
                    ])->values()->all(),
                'reminders' => RealPetReminder::where('real_pet_id', $pet->id)->orderBy('id')->get()
                    ->map(fn (RealPetReminder $r): array => [
                        'kind' => $r->kind, 'title' => $r->title, 'next_due_on' => $r->next_due_on?->toDateString(),
                        'repeat_days' => $r->repeat_days, 'note' => $r->note,
                    ])->values()->all(),
                'entries' => RealPetEntry::where('real_pet_id', $pet->id)->orderBy('on_date')->orderBy('id')->get()
                    ->map(fn (RealPetEntry $e): array => [
                        'type' => $e->type, 'on_date' => $e->on_date->toDateString(), 'weight_grams' => $e->weight_grams,
                        'minutes' => $e->minutes, 'kind' => $e->kind, 'title' => $e->title, 'note' => $e->note, 'user_id' => $e->user_id,
                    ])->values()->all(),
            ])->values()->all();
    }

    /** Rows the export would add (for the export size limit). */
    public function exportRowCount(Family $family): int
    {
        $petIds = RealPet::where('family_id', $family->id)->pluck('id');
        if ($petIds->isEmpty()) {
            return 0;
        }

        return RealPetEntry::whereIn('real_pet_id', $petIds)->count()
            + RealPetTaskCheck::whereIn('task_id', RealPetTask::whereIn('real_pet_id', $petIds)->select('id'))->count();
    }

    /** @return array<string, mixed> */
    private function profile(RealPet $pet): array
    {
        return [
            'id' => $pet->id,
            'species' => $pet->species,
            'name' => $pet->name,
            'breed_slug' => $pet->breed_slug,
            'breed_name' => $pet->breed_name,
            'birth_date' => $pet->birth_date?->toDateString(),
            'sex' => $pet->sex,
            'arrived_on' => $pet->arrived_on?->toDateString(),
            'from_pet_id' => $pet->from_pet_id,
            'reminders_enabled' => (bool) $pet->reminders_enabled,
            'vet_name' => $pet->vet_name,
            'vet_phone' => $pet->vet_phone,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function tasksPayload(RealPet $pet, CarbonImmutable $today, ?User $child): array
    {
        $tasks = $pet->tasks()->get();
        $checks = RealPetTaskCheck::with('user:id,name,role')
            ->whereIn('task_id', $tasks->pluck('id'))->whereDate('local_date', $today->toDateString())
            ->get()->keyBy('task_id');

        return $tasks->map(function (RealPetTask $task) use ($checks, $child): array {
            /** @var RealPetTaskCheck|null $check */
            $check = $checks->get($task->id);
            $row = ['id' => $task->id, 'kind' => $task->kind, 'title' => $task->title, 'done' => $check !== null];
            if ($child !== null) {
                $row['done_by_me'] = $check !== null && $check->user_id === $child->id;
            } else {
                $row['done_by'] = $check?->user !== null ? ['id' => $check->user->id, 'name' => $check->user->name, 'role' => $check->user->role->value] : null;
            }

            return $row;
        })->values()->all();
    }

    /** @return array<string, mixed> */
    private function entryPayload(RealPetEntry $e): array
    {
        return [
            'id' => $e->id,
            'type' => $e->type,
            'on_date' => $e->on_date->toDateString(),
            'weight_grams' => $e->weight_grams,
            'minutes' => $e->minutes,
            'kind' => $e->kind,
            'title' => $e->title,
            'note' => $e->note,
            'by' => $e->user !== null ? ['id' => $e->user->id, 'name' => $e->user->name, 'role' => $e->user->role->value] : null,
        ];
    }

    /**
     * Consecutive family days on which every current task was ticked; today counts once complete.
     */
    public function streak(RealPet $pet, CarbonImmutable $today): int
    {
        $taskIds = RealPetTask::where('real_pet_id', $pet->id)->pluck('id');
        if ($taskIds->isEmpty()) {
            return 0;
        }
        $total = $taskIds->count();
        $counts = RealPetTaskCheck::whereIn('task_id', $taskIds)
            ->whereDate('local_date', '>=', $today->subDays(400)->toDateString())
            ->selectRaw('local_date::text AS day, COUNT(*) AS n')
            ->groupBy('local_date')
            ->pluck('n', 'day')
            ->map(fn ($n) => (int) $n);

        $day = ($counts[$today->toDateString()] ?? 0) >= $total ? $today : $today->subDay();
        $streak = 0;
        while (($counts[$day->toDateString()] ?? 0) >= $total) {
            $streak++;
            $day = $day->subDay();
        }

        return $streak;
    }

    /** @return 'none'|'overdue'|'due_today'|'due_soon'|'later' */
    public static function reminderStatus(RealPetReminder $reminder, CarbonImmutable $today): string
    {
        if ($reminder->next_due_on === null) {
            return 'none';
        }
        $due = CarbonImmutable::parse($reminder->next_due_on->toDateString(), $today->getTimezone())->startOfDay();

        return match (true) {
            $due->lt($today) => 'overdue',
            $due->equalTo($today) => 'due_today',
            $due->lte($today->addDays(7)) => 'due_soon',
            default => 'later',
        };
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws RealPetException
     */
    private function assertDates(Family $family, array $data): void
    {
        foreach (['birth_date', 'arrived_on'] as $field) {
            if (isset($data[$field]) && is_string($data[$field])) {
                $this->assertDate($family, $data[$field], $field);
            }
        }
    }

    /** @throws RealPetException */
    private function assertDate(Family $family, string $date, string $field): void
    {
        $day = CarbonImmutable::parse($date, $family->timezone)->startOfDay();
        if ($day->gt($this->today($family)) || $day->lt(CarbonImmutable::parse(self::EARLIEST_DATE, $family->timezone))) {
            throw new RealPetException('invalid_date', "The {$field} must be between ".self::EARLIEST_DATE.' and today.');
        }
    }

    /** @throws RealPetException */
    private function assertEntryRoom(int $petId, string $type, string $date): void
    {
        if (RealPetEntry::where('real_pet_id', $petId)->where('type', $type)->whereDate('on_date', $date)->count() >= self::MAX_ENTRIES_PER_DAY) {
            throw new RealPetException('too_many_entries', 'Up to '.self::MAX_ENTRIES_PER_DAY.' entries of one kind per day.');
        }
    }

    private static function clean(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : null;

        return $value === null || $value === '' ? null : $value;
    }
}
