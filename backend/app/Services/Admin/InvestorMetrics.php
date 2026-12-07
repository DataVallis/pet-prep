<?php

namespace App\Services\Admin;

use App\Enums\ActivityType;
use App\Enums\CertificateOutcome;
use App\Enums\FamilyRole;
use App\Enums\Species;
use App\Filament\Widgets\CareActivityChart;
use App\Models\ChallengeCertificate;
use App\Models\ChallengeCredit;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\Pet;
use App\Support\FamilyLocation;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Investor statistics (David 2026-12-07: »dobre statistike rabimo za
 * investitorje, pa tk da lahko pokažemo«). Every number counts only real
 * families — `Family::counted()` leaves out families marked internal / test
 * and every family with a superadmin member. Days and weeks are on the admin
 * wall clock (Europe/Ljubljana); storage is UTC.
 *
 * Definitions (also shown on the page):
 * - care action = a child's care activity row (feeding, water, walks, take-outs,
 *   hygiene, school, play, cuddles — CareActivityChart without incidents);
 * - active family on a day = at least one care action on one of its pets;
 * - active child (DAU / WAU / MAU) = a child who did a care action;
 * - week N retention of a sign-up cohort = share of its families active in
 *   days [7N, 7N + 7) after the family was created.
 */
class InvestorMetrics
{
    public const TIMEZONE = 'Europe/Ljubljana';

    /** @var list<int> */
    public const RETENTION_WEEKS = [1, 2, 4, 8];

    private const INCIDENTS = [
        ActivityType::PetAccident, ActivityType::PetChewed, ActivityType::PetScratched,
        ActivityType::PetLitterAccident, ActivityType::PetCoatMatted, ActivityType::IgnoredWarning,
    ];

    /** @return list<string> */
    public static function careTypes(): array
    {
        $incidents = array_map(fn (ActivityType $t): string => $t->value, self::INCIDENTS);

        return array_values(array_diff(CareActivityChart::chartedTypes(), $incidents));
    }

    /** @return Builder<Family> */
    public function families(): Builder
    {
        return Family::query()->counted();
    }

    private function familyIds(): Builder
    {
        return $this->families()->select('families.id');
    }

    /** Care actions of counted families (base query on activities_log). */
    public function careActions(): QueryBuilder
    {
        return DB::table('activities_log')
            ->join('pets', 'pets.id', '=', 'activities_log.pet_id')
            ->whereIn('pets.family_id', $this->familyIds())
            ->whereIn('activities_log.activity_type', self::careTypes());
    }

    /** SQL for the local calendar day of a UTC timestamp column. */
    public static function dayExpr(string $column): string
    {
        return DB::connection()->getDriverName() === 'pgsql'
            ? "to_char(({$column} AT TIME ZONE 'UTC') AT TIME ZONE '".self::TIMEZONE."', 'YYYY-MM-DD')"
            : "strftime('%Y-%m-%d', {$column})";
    }

    private function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TIMEZONE);
    }

    /**
     * Headline numbers.
     *
     * @return array<string, int|float|null>
     */
    public function totals(): array
    {
        $now = $this->now();
        $members = FamilyMember::query()->whereIn('family_id', $this->familyIds());
        $pets = Pet::query()->whereIn('family_id', $this->familyIds());
        $credits = ChallengeCredit::query()->whereIn('family_id', $this->familyIds())->whereNull('revoked_at');

        $activeChildrenSince = fn (CarbonImmutable $since): int => (int) $this->careActions()
            ->whereNotNull('activities_log.actor_user_id')
            ->where('activities_log.created_at', '>=', $since->utc())
            ->distinct()->count('activities_log.actor_user_id');
        $activeFamiliesSince = fn (CarbonImmutable $since): int => (int) $this->careActions()
            ->where('activities_log.created_at', '>=', $since->utc())
            ->distinct()->count('pets.family_id');

        $mau = $activeChildrenSince($now->subDays(29)->startOfDay());
        $dauAvg = $this->averageDailyActiveChildren(30);

        return [
            'families' => $this->families()->count(),
            'families_30d' => $this->families()->where('families.created_at', '>=', $now->subDays(29)->startOfDay()->utc())->count(),
            'parents' => $members->clone()->where('role', FamilyRole::Parent->value)->count(),
            'children' => $members->clone()->where('role', FamilyRole::Child->value)->count(),
            'pets' => $pets->clone()->count(),
            'pets_active' => $pets->clone()->where('is_active', true)->where('is_game_over', false)->count(),
            'dogs' => $pets->clone()->where('species', Species::Dog->value)->count(),
            'cats' => $pets->clone()->where('species', Species::Cat->value)->count(),
            'active_families_7d' => $activeFamiliesSince($now->subDays(6)->startOfDay()),
            'active_families_30d' => $activeFamiliesSince($now->subDays(29)->startOfDay()),
            'dau' => $activeChildrenSince($now->startOfDay()),
            'wau' => $activeChildrenSince($now->subDays(6)->startOfDay()),
            'mau' => $mau,
            'dau_avg_30d' => $dauAvg,
            'stickiness' => $mau > 0 ? round($dauAvg / $mau * 100, 1) : null,
            'care_total' => (int) $this->careActions()->count(),
            'care_30d' => (int) $this->careActions()->where('activities_log.created_at', '>=', $now->subDays(29)->startOfDay()->utc())->count(),
            'paid_live' => $credits->clone()->where(fn ($q) => $q->whereNull('environment')->orWhere('environment', '!=', 'SANDBOX'))->count(),
            'paid_sandbox' => $credits->clone()->where('environment', 'SANDBOX')->count(),
            'certificates' => ChallengeCertificate::query()->whereIn('family_id', $this->familyIds())->where('outcome', CertificateOutcome::Certificate->value)->count(),
            'reports' => ChallengeCertificate::query()->whereIn('family_id', $this->familyIds())->where('outcome', CertificateOutcome::Report->value)->count(),
            'countries' => count($this->countries()),
        ];
    }

    /** Mean number of active children per day over the last `$days` days (today included). */
    public function averageDailyActiveChildren(int $days): float
    {
        $since = $this->now()->subDays($days - 1)->startOfDay();
        $day = self::dayExpr('activities_log.created_at');
        $rows = $this->careActions()
            ->whereNotNull('activities_log.actor_user_id')
            ->where('activities_log.created_at', '>=', $since->utc())
            ->selectRaw("{$day} as day, count(distinct activities_log.actor_user_id) as n")
            ->groupByRaw($day)
            ->pluck('n');

        return round($rows->sum() / $days, 1);
    }

    /**
     * Monday dates (Y-m-d) of the last `$weeks` weeks, oldest first.
     *
     * @return list<string>
     */
    public function weekStarts(int $weeks): array
    {
        $monday = $this->now()->startOfWeek();
        $out = [];
        for ($i = $weeks - 1; $i >= 0; $i--) {
            $out[] = $monday->subWeeks($i)->format('Y-m-d');
        }

        return $out;
    }

    private static function weekOf(string $date): string
    {
        return CarbonImmutable::createFromFormat('Y-m-d', $date, self::TIMEZONE)->startOfWeek()->format('Y-m-d');
    }

    /**
     * Cumulative families / children / pets at the end of each week.
     *
     * @return array{weeks: list<string>, families: list<int>, children: list<int>, pets: list<int>}
     */
    public function cumulativeGrowth(int $weeks): array
    {
        $starts = $this->weekStarts($weeks);
        $series = [
            'families' => $this->createdDays(DB::table('families')->whereIn('id', $this->familyIds()), 'families.created_at'),
            'children' => $this->createdDays(DB::table('family_user')->whereIn('family_id', $this->familyIds())->where('role', FamilyRole::Child->value), 'family_user.created_at'),
            'pets' => $this->createdDays(DB::table('pets')->whereIn('family_id', $this->familyIds()), 'pets.created_at'),
        ];

        $out = ['weeks' => $starts];
        foreach ($series as $key => $days) {
            $values = [];
            foreach ($starts as $start) {
                $end = CarbonImmutable::createFromFormat('Y-m-d', $start, self::TIMEZONE)->addDays(6)->format('Y-m-d');
                $values[] = array_sum(array_filter($days, fn (string $d): bool => $d <= $end, ARRAY_FILTER_USE_KEY));
            }
            $out[$key] = $values;
        }

        return $out;
    }

    /** @return array<string, int> local day => rows created */
    private function createdDays(QueryBuilder $query, string $column): array
    {
        $day = self::dayExpr($column);

        return $query->selectRaw("{$day} as day, count(*) as n")->groupByRaw($day)->pluck('n', 'day')
            ->map(fn ($n): int => (int) $n)->all();
    }

    /**
     * Per week: active families, active children and care actions.
     *
     * @return array{weeks: list<string>, active_families: list<int>, active_children: list<int>, care_actions: list<int>, new_families: list<int>}
     */
    public function weeklyEngagement(int $weeks): array
    {
        $starts = $this->weekStarts($weeks);
        $since = CarbonImmutable::createFromFormat('Y-m-d', $starts[0], self::TIMEZONE)->startOfDay();
        $day = self::dayExpr('activities_log.created_at');

        $rows = $this->careActions()
            ->where('activities_log.created_at', '>=', $since->utc())
            ->selectRaw("{$day} as day, pets.family_id as family_id, activities_log.actor_user_id as actor, count(*) as n")
            ->groupByRaw("{$day}, pets.family_id, activities_log.actor_user_id")
            ->get();

        $families = $children = $actions = array_fill_keys($starts, []);
        $actions = array_fill_keys($starts, 0);
        foreach ($rows as $row) {
            $week = self::weekOf((string) $row->day);
            if (! array_key_exists($week, $actions)) {
                continue;
            }
            $families[$week][(int) $row->family_id] = true;
            if ($row->actor !== null) {
                $children[$week][(int) $row->actor] = true;
            }
            $actions[$week] += (int) $row->n;
        }

        $newFamilies = array_fill_keys($starts, 0);
        foreach ($this->createdDays(DB::table('families')->whereIn('id', $this->familyIds()), 'families.created_at') as $d => $n) {
            $week = self::weekOf($d);
            if (array_key_exists($week, $newFamilies)) {
                $newFamilies[$week] += $n;
            }
        }

        return [
            'weeks' => $starts,
            'active_families' => array_values(array_map('count', $families)),
            'active_children' => array_values(array_map('count', $children)),
            'care_actions' => array_values($actions),
            'new_families' => array_values($newFamilies),
        ];
    }

    /**
     * Sign-up cohorts by week with the share of families active in week N.
     * A cell is null while week N has not fully passed for the cohort.
     *
     * @return list<array{week: string, size: int, cells: array<int, float|null>}>
     */
    public function retentionCohorts(int $weeks): array
    {
        $starts = $this->weekStarts($weeks);
        $since = CarbonImmutable::createFromFormat('Y-m-d', $starts[0], self::TIMEZONE)->startOfDay();
        $today = $this->now()->startOfDay();

        $families = $this->families()
            ->where('families.created_at', '>=', $since->utc())
            ->get(['families.id', 'families.created_at']);
        if ($families->isEmpty()) {
            return [];
        }

        $day = self::dayExpr('activities_log.created_at');
        $active = [];
        foreach ($this->careActions()
            ->whereIn('pets.family_id', $families->pluck('id'))
            ->selectRaw("pets.family_id as family_id, {$day} as day")
            ->groupByRaw("pets.family_id, {$day}")
            ->get() as $row) {
            $active[(int) $row->family_id][(string) $row->day] = true;
        }

        $cohorts = [];
        foreach ($families as $family) {
            $created = CarbonImmutable::parse($family->created_at)->setTimezone(self::TIMEZONE)->startOfDay();
            $week = $created->startOfWeek()->format('Y-m-d');
            $cohorts[$week]['size'] = ($cohorts[$week]['size'] ?? 0) + 1;
            foreach (self::RETENTION_WEEKS as $n) {
                $from = $created->addDays(7 * $n);
                if ($from->addDays(7)->gt($today->addDay())) {
                    $cohorts[$week]['eligible'][$n] = ($cohorts[$week]['eligible'][$n] ?? 0);

                    continue;
                }
                $cohorts[$week]['eligible'][$n] = ($cohorts[$week]['eligible'][$n] ?? 0) + 1;
                $hit = false;
                for ($d = 0; $d < 7; $d++) {
                    if (isset($active[$family->id][$from->addDays($d)->format('Y-m-d')])) {
                        $hit = true;
                        break;
                    }
                }
                $cohorts[$week]['retained'][$n] = ($cohorts[$week]['retained'][$n] ?? 0) + ($hit ? 1 : 0);
            }
        }

        ksort($cohorts);
        $out = [];
        foreach ($cohorts as $week => $c) {
            $cells = [];
            foreach (self::RETENTION_WEEKS as $n) {
                $eligible = $c['eligible'][$n] ?? 0;
                $cells[$n] = $eligible > 0 ? round(($c['retained'][$n] ?? 0) / $eligible * 100) : null;
            }
            $out[] = ['week' => $week, 'size' => $c['size'], 'cells' => $cells];
        }

        return $out;
    }

    /**
     * Families, children, pets and active families (30 days) per country —
     * country from the family time zone (FamilyLocation), biggest first.
     *
     * @return list<array{code: string|null, families: int, children: int, pets: int, active_30d: int}>
     */
    public function countries(): array
    {
        $since = $this->now()->subDays(29)->startOfDay()->utc();
        $rows = $this->families()
            ->toBase()
            ->select('families.id', 'families.timezone')
            ->selectSub(DB::table('family_user')->selectRaw('count(*)')->whereColumn('family_user.family_id', 'families.id')->where('role', FamilyRole::Child->value), 'children')
            ->selectSub(DB::table('pets')->selectRaw('count(*)')->whereColumn('pets.family_id', 'families.id'), 'pets')
            ->selectSub(DB::table('activities_log')->selectRaw('count(*)')
                ->join('pets', 'pets.id', '=', 'activities_log.pet_id')
                ->whereColumn('pets.family_id', 'families.id')
                ->whereIn('activities_log.activity_type', self::careTypes())
                ->where('activities_log.created_at', '>=', $since), 'care_30d')
            ->get();

        $byCountry = [];
        foreach ($rows as $row) {
            $code = FamilyLocation::countryCode($row->timezone);
            $key = $code ?? '';
            $byCountry[$key] ??= ['code' => $code, 'families' => 0, 'children' => 0, 'pets' => 0, 'active_30d' => 0];
            $byCountry[$key]['families']++;
            $byCountry[$key]['children'] += (int) $row->children;
            $byCountry[$key]['pets'] += (int) $row->pets;
            $byCountry[$key]['active_30d'] += (int) $row->care_30d > 0 ? 1 : 0;
        }

        usort($byCountry, fn (array $a, array $b): int => [$b['families'], $b['pets']] <=> [$a['families'], $a['pets']]);

        return array_values($byCountry);
    }

    /**
     * Pets per breed in counted families, biggest first.
     *
     * @return array<string, int>
     */
    public function breeds(): array
    {
        return DB::table('pets')
            ->whereIn('family_id', $this->familyIds())
            ->selectRaw('breed_type, count(*) as n')
            ->groupBy('breed_type')
            ->orderByDesc('n')
            ->orderBy('breed_type')
            ->pluck('n', 'breed_type')
            ->map(fn ($n): int => (int) $n)
            ->all();
    }
}
