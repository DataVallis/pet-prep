<?php

namespace App\Services;

use App\Enums\AppFeature;
use App\Enums\HolidaySitter;
use App\Enums\HolidayStatus;
use App\Models\Pet;
use App\Models\PetHoliday;
use App\Models\User;
use App\Services\GameLoop\PetLoopGuard;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * M6-N03 (PRODUCT_SPEC §14.3): a family holiday with a pet-sitter.
 *
 *  - The parent announces it (from tomorrow, pet's clock); the child prepares the care before it
 *    starts: picks a sitter and packs the bag. Not preparing costs nothing.
 *  - The tick starts it at the pet-local midnight by switching the hard stop on and ends it after
 *    its last day — a holiday IS a hard stop for every other rule (decay, routines, Care Score …).
 *  - The hard stop is only switched off again when the holiday switched it on. A parent who resumes
 *    the pet earlier ends the holiday ({@see HardStopService::set()} → {@see endEarly()}).
 *  - A parent who stops the pet himself during the holiday keeps it stopped after it ({@see keepStopped()}).
 *  - Switching the feature off never leaves a pet stuck: a started holiday still ends by itself.
 *
 * Every write holds the pet's row lock first.
 */
class HolidayCareService
{
    public const MAX_DAYS = 14;

    /** At most MAX_DAYS holiday days in this many days (= one 12-week challenge). */
    public const WINDOW_DAYS = 84;

    public const MAX_AHEAD_DAYS = 60;

    /** What the child packs; all of it is needed. @var array<string, list<string>> */
    public const BAG = [
        'dog' => ['food', 'bowls', 'leash', 'bed', 'toy', 'vet_number'],
        'cat' => ['food', 'bowls', 'litter', 'carrier', 'toy', 'vet_number'],
    ];

    public function __construct(
        private readonly AppSettingsService $settings,
        private readonly HardStopService $hardStops,
        private readonly PetLoopGuard $guard,
        private readonly DailyWalkService $dailyWalks,
    ) {}

    public function availableFor(Pet $pet): bool
    {
        return $this->settings->appFeatureEnabled(AppFeature::HolidayCare, $pet->family);
    }

    /** The planned or running holiday. */
    public function open(Pet $pet): ?PetHoliday
    {
        return PetHoliday::where('pet_id', $pet->id)->whereIn('status', [HolidayStatus::Planned, HolidayStatus::Active])->first();
    }

    /** Holiday days this pet may still have now. */
    public function daysLeft(Pet $pet): int
    {
        $since = $this->today($pet)->subDays(self::WINDOW_DAYS)->toDateString();
        $used = PetHoliday::where('pet_id', $pet->id)->where('status', '!=', HolidayStatus::Cancelled)->where('ends_on', '>', $since)->get()
            ->sum(fn (PetHoliday $h): int => $h->days());

        return max(0, self::MAX_DAYS - $used);
    }

    /**
     * Announce a holiday. Returns the refusal, or null when saved.
     *
     * @return 'not_available'|'pet_not_playing'|'already_planned'|'bad_dates'|'too_many_days'|null
     */
    public function plan(Pet $pet, User $parent, string $startsOn, string $endsOn): ?string
    {
        if (! $this->availableFor($pet)) {
            return 'not_available';
        }

        return DB::transaction(function () use ($pet, $parent, $startsOn, $endsOn): ?string {
            $pet = Pet::whereKey($pet->id)->lockForUpdate()->firstOrFail();
            if (! $pet->is_active || $pet->is_game_over || $pet->born_at === null) {
                return 'pet_not_playing';
            }
            if ($this->open($pet) !== null) {
                return 'already_planned';
            }
            $today = $this->today($pet);
            if ($endsOn < $startsOn || $startsOn <= $today->toDateString() || $startsOn > $today->addDays(self::MAX_AHEAD_DAYS)->toDateString()) {
                return 'bad_dates';
            }
            $holiday = new PetHoliday(['pet_id' => $pet->id, 'created_by' => $parent->id, 'starts_on' => $startsOn, 'ends_on' => $endsOn]);
            if ($holiday->days() > $this->daysLeft($pet)) {
                return 'too_many_days';
            }
            $holiday->save();

            return null;
        });
    }

    /** Cancel a planned holiday, or end a running one now (the pet is back). Nothing open = nothing to do. */
    public function cancel(Pet $pet): void
    {
        DB::transaction(function () use ($pet): void {
            $pet = Pet::whereKey($pet->id)->lockForUpdate()->firstOrFail();
            $holiday = $this->open($pet);
            if ($holiday?->status === HolidayStatus::Planned) {
                $holiday->update(['status' => HolidayStatus::Cancelled, 'finished_at' => now()]);
            } elseif ($holiday !== null) {
                $this->finish($pet, $holiday);
            }
        });
    }

    /**
     * The child prepares the care of the planned holiday (may be changed until it starts).
     *
     * @param  list<string>  $packed
     * @return 'no_holiday'|'bag_incomplete'|null
     */
    public function prepare(Pet $pet, User $child, HolidaySitter $sitter, array $packed): ?string
    {
        return DB::transaction(function () use ($pet, $child, $sitter, $packed): ?string {
            $pet = Pet::whereKey($pet->id)->lockForUpdate()->firstOrFail();
            $holiday = $this->open($pet);
            if ($holiday?->status !== HolidayStatus::Planned || ! $this->availableFor($pet)) {
                return 'no_holiday';
            }
            $bag = self::BAG[$pet->speciesValue()->value];
            if (array_diff($bag, $packed) !== []) {
                return 'bag_incomplete';
            }
            $holiday->update(['sitter' => $sitter, 'packed' => $bag, 'prepared_by' => $child->id, 'prepared_at' => now()]);

            return null;
        });
    }

    /** HardStopService: the pet plays again before the holiday's end (inside the pet's row lock). */
    public static function endEarly(Pet $pet): void
    {
        $holiday = PetHoliday::where('pet_id', $pet->id)->where('status', HolidayStatus::Active)->first();
        $holiday?->update([
            'status' => HolidayStatus::Finished,
            'finished_at' => now(),
            'ends_on' => max($holiday->starts_on, min($holiday->ends_on, $pet->localDate(now()))),
        ]);
    }

    /** HardStopService: the parent stopped the pet himself during its holiday, so the holiday's end does not resume it. */
    public static function keepStopped(Pet $pet): void
    {
        PetHoliday::where('pet_id', $pet->id)->where('status', HolidayStatus::Active)->update(['paused_pet' => false]);
    }

    /**
     * Tick stage of `pets:process-decay`, before the decay: start and end holidays.
     *
     * @return array{checked: int, changed: int, failed: int}
     */
    public function processDue(): array
    {
        // The most eastern zone is 14 h ahead of UTC; the exact pet-local check is under the lock.
        $latest = now()->utc()->addHours(14)->toDateString();
        $petIds = PetHoliday::query()
            ->where('status', HolidayStatus::Active)
            ->orWhere(fn ($q) => $q->where('status', HolidayStatus::Planned)->where('starts_on', '<=', $latest))
            ->pluck('pet_id');

        $changed = 0;
        $failed = 0;
        foreach ($petIds as $petId) {
            try {
                $changed += DB::transaction(fn (): bool => $this->processPet((int) $petId)) ? 1 : 0;
            } catch (Throwable $e) {
                $failed++;
                $this->guard->failed('holidays', (int) $petId, $e);
            }
        }

        return ['checked' => $petIds->count(), 'changed' => $changed, 'failed' => $failed];
    }

    private function processPet(int $petId): bool
    {
        $pet = Pet::whereKey($petId)->lockForUpdate()->first();
        $holiday = $pet === null ? null : $this->open($pet);
        if ($pet === null || $holiday === null) {
            return false;
        }

        $today = $pet->localDate(now());
        $playing = $pet->is_active && ! $pet->is_game_over;

        if ($holiday->status === HolidayStatus::Active) {
            if ($playing && $today <= $holiday->ends_on) {
                return false;
            }
            // Deactivated in /admin: the hard stop can't be lifted now — the holiday ends once the pet is active again.
            if (! $pet->is_active && ! $pet->is_game_over) {
                return false;
            }
            $this->finish($pet, $holiday);

            return true;
        }

        if ($today < $holiday->starts_on && $playing) {
            return false;
        }
        // The game ended, or the server slept over the whole holiday.
        if (! $playing || $today > $holiday->ends_on) {
            $holiday->update(['status' => HolidayStatus::Cancelled, 'finished_at' => now()]);

            return true;
        }

        $result = $this->hardStops->set($pet->id, true);
        $holiday->update(['status' => HolidayStatus::Active, 'started_at' => now(), 'paused_pet' => (bool) ($result['changed'] ?? false)]);

        return true;
    }

    private function finish(Pet $pet, PetHoliday $holiday): void
    {
        self::endEarly($pet);
        if ($holiday->paused_pet) {
            // The day that just ended was a holiday: close it before the pet plays again, or the
            // decay stage of this same tick would close it as a day without a walk (illness).
            if ($this->dailyWalks->closeDayIfNeeded($pet, now(), allowIllness: false)) {
                $pet->save();
            }
            $this->hardStops->set($pet->id, false);
        }
    }

    private function today(Pet $pet): CarbonImmutable
    {
        return CarbonImmutable::parse($pet->localDate(now()));
    }

    /**
     * The parent's card.
     *
     * @return array{available: bool, days_left: int, earliest: string, latest: string, max_days: int, holiday: array{starts_on: string, ends_on: string, days: int, status: 'planned'|'active', sitter: 'grandparents'|'neighbour'|'friend'|'pet_hotel'|null, prepared: bool, resumes: bool}|null}
     */
    public function parentPayload(Pet $pet): array
    {
        $holiday = $this->open($pet);
        $today = $this->today($pet);

        return [
            // False = not offered to this family (admin switch) or the pet does not play.
            'available' => $this->availableFor($pet) && $pet->is_active && ! $pet->is_game_over && $pet->born_at !== null,
            'days_left' => $this->daysLeft($pet),
            'earliest' => $today->addDay()->toDateString(),
            'latest' => $today->addDays(self::MAX_AHEAD_DAYS)->toDateString(),
            'max_days' => self::MAX_DAYS,
            // A planned or running holiday (also shown when the switch was turned off meanwhile).
            'holiday' => $holiday === null ? null : [
                'starts_on' => $holiday->starts_on,
                'ends_on' => $holiday->ends_on,
                'days' => $holiday->days(),
                'status' => $holiday->status->value,
                'sitter' => $holiday->sitter?->value,
                'prepared' => $holiday->prepared_at !== null,
                // False = the parent stopped the pet himself: it stays stopped after the holiday.
                'resumes' => $holiday->status === HolidayStatus::Planned ? ! $pet->is_hard_stopped : $holiday->paused_pet,
            ],
        ];
    }

    /**
     * M6-C04 (CHAPTERS_SPEC §3.3): the holiday of chapter 2 on the parent's chapter card — one
     * rating »priprava na dopust«. `none` = no holiday in this chapter yet (`available` = the parent
     * can announce one: the switch is on for the family), `planned` = announced, the care not yet
     * prepared, `prepared` = the child prepared the care (also once it ran), `not_prepared` = it ran
     * without preparation. Null for every pet that is not a dog in chapter 2. Never touches the
     * Care Score: holiday days are hard-stop days.
     *
     * @return array{status: 'none'|'planned'|'prepared'|'not_prepared', available: bool, starts_on: string|null}|null
     */
    public function chapterSummary(Pet $pet): ?array
    {
        if ($pet->chapterNumber() !== 2 || $pet->speciesValue()->value !== 'dog' || $pet->chapter_started_at === null) {
            return null;
        }
        $from = $pet->localDate(CarbonImmutable::instance($pet->chapter_started_at));
        $holiday = PetHoliday::where('pet_id', $pet->id)->where('status', '!=', HolidayStatus::Cancelled)
            ->where('starts_on', '>=', $from)->orderByDesc('starts_on')->first();
        $status = match (true) {
            $holiday === null => 'none',
            $holiday->prepared_at !== null => 'prepared',
            $holiday->status === HolidayStatus::Planned => 'planned',
            default => 'not_prepared',
        };

        return ['status' => $status, 'available' => $this->availableFor($pet), 'starts_on' => $holiday?->starts_on];
    }

    /**
     * The child's card: the planned / running holiday, or one that ended today or yesterday (welcome back).
     *
     * @return array{starts_on: string, ends_on: string, status: 'planned'|'active'|'finished', sitter: 'grandparents'|'neighbour'|'friend'|'pet_hotel'|null, prepared: bool, bag: list<'food'|'bowls'|'leash'|'bed'|'toy'|'vet_number'|'litter'|'carrier'>}|null
     */
    public function childPayload(Pet $pet): ?array
    {
        $holiday = $this->open($pet)
            ?? PetHoliday::where('pet_id', $pet->id)->where('status', HolidayStatus::Finished)->where('finished_at', '>', now()->subDay())->latest('id')->first();
        if ($holiday === null || ($holiday->status === HolidayStatus::Planned && ! $this->availableFor($pet))) {
            return null;
        }

        return [
            'starts_on' => $holiday->starts_on,
            'ends_on' => $holiday->ends_on,
            'status' => $holiday->status->value,
            'sitter' => $holiday->sitter?->value,
            'prepared' => $holiday->prepared_at !== null,
            'bag' => self::BAG[$pet->speciesValue()->value],
        ];
    }
}
