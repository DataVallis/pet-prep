<?php

use App\Models\Pet;
use App\Models\PetContract;
use App\Models\PushNotification;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

/*
|--------------------------------------------------------------------------
| »24-hour day« integration test (ROADMAP M1-10)
|--------------------------------------------------------------------------
| One whole day of a paid dog in the normal suite: the real game loop
| (`pets:process-decay` every 5 minutes, like production's every-minute tick — a gap
| over 5 minutes counts as a scheduler outage) and an attentive child who opens the
| app every half hour from 07:00 to 21:00 and does what the child state offers
| (feed, water, clean, take out, chewing, steps in the evening). Quiet hours 21:00–07:00.
|
| What a child who does everything right must never meet in a day: a 5xx, an action
| the state offers but the server refuses, illness, game over, hunger or thirst at the
| critical threshold, a parent alarm / critical push (except the by-design mess push).
| And the day must really have happened: meals and water given, steps recorded, the
| night left alone (no child action inside quiet hours).
|
| The 12-week version of the same loop (both species, certificate) is the opt-in
| tests/Journey/TwelveWeekJourneyTest.php — this one is short enough for every CI run.
*/

const TFH_TZ = 'Europe/Ljubljana';

beforeEach(function () {
    seedLifeStageData();
    config(['push.enabled' => true]);
    Queue::fake();
});

afterEach(function () {
    Carbon::setTestNow();
});

/** @return array{0: int, 1: array<string, mixed>} */
function tfhCall(User $child, string $method, string $uri, array $body = []): array
{
    test()->actingAs($child, 'sanctum');
    $res = test()->json($method, $uri, $body);
    app('auth')->forgetGuards();

    return [$res->status(), $res->json() ?? []];
}

/** The next action the app offers an attentive child (dog), from the child state — or null. */
function tfhNextAction(array $s, Carbon $now, bool $stepsDone): ?array
{
    if (($s['lock']['is_locked'] ?? false) || ($s['sleep']['asleep'] ?? false)) {
        return null;
    }
    if ($s['behaviour']['can_resolve_chewing'] ?? false) {
        return ['resolve-chewing', '/api/child/pet/resolve-chewing', []];
    }
    if (($s['pet']['needs_cleaning'] ?? false) === true) {
        return ['clean', '/api/child/pet/clean', []];
    }
    if ($s['feeding']['can_feed'] ?? false) {
        return ['feed', '/api/child/pet/feed', []];
    }
    if ($s['water']['can_water'] ?? false) {
        return ['water', '/api/child/pet/water', []];
    }
    if ($s['behaviour']['can_take_out'] ?? false) {
        $due = $s['behaviour']['take_out']['next_due_at'] ?? null;
        if ($due !== null && Carbon::parse($due)->lessThanOrEqualTo($now->copy()->addMinutes(40))) {
            return ['take-out', '/api/child/pet/take-out', []];
        }
    }
    if (! $stepsDone && $now->copy()->setTimezone(TFH_TZ)->hour >= 17 && isset($s['steps']['goal'])) {
        return ['steps', '/api/child/pet/steps', ['steps_today' => (int) $s['steps']['goal'] + 300, 'source' => 'healthkit', 'recorded_at' => $now->toIso8601String()]];
    }

    return null;
}

it('lets an attentive child care for a dog through a whole day of real ticks without meeting a bug', function () {
    $start = Carbon::parse('2026-11-03 07:00', TFH_TZ)->utc();
    Carbon::setTestNow($start);

    $parent = User::factory()->parent()->create(['timezone' => TFH_TZ]);
    $child = User::factory()->child()->create(['parent_id' => $parent->id]);
    setQuietHours(['parent_id' => $parent->id, 'bedtime_start' => '21:00', 'bedtime_end' => '07:00']);
    $pet = Pet::factory()->purchased()->create([
        'user_id' => $child->id, 'born_at' => now(), 'breed_type' => 'labrador_retriever',
        'arrival_age_months' => 2, 'origin' => 'bought', 'behaviour_events_enabled' => true,
    ]);
    PetContract::create(['pet_id' => $pet->id, 'user_id' => $child->id, 'signature_format' => 'svg_path', 'signature' => 'M1 1 L2 2', 'signed_at' => now()]);

    $findings = [];
    $counts = [];
    $actedAt = [];
    $stepsDone = false;
    $end = $start->copy()->addDay();

    for ($at = $start->copy(); $at->lessThan($end); $at->addMinutes(5)) {
        Carbon::setTestNow($at);
        Artisan::call('pets:process-decay');
        $local = $at->copy()->setTimezone(TFH_TZ);
        if ($local->hour < 7 || $local->hour >= 21 || ! in_array($local->minute, [10, 40], true)) {
            continue;
        }
        for ($i = 0; $i < 8; $i++) {
            [$code, $s] = tfhCall($child, 'GET', '/api/child/pet');
            if ($code !== 200) {
                $findings[] = "{$local->format('H:i')} GET /api/child/pet → {$code}";
                break;
            }
            $p = $s['pet'];
            if ($p['is_game_over'] ?? false) {
                $findings[] = "{$local->format('H:i')} game over";
                break 2;
            }
            if ($p['is_ill'] ?? false) {
                $findings[] = "{$local->format('H:i')} ill";
            }
            if ((int) ($p['escalation_level'] ?? 0) >= 2 && min((int) $p['hunger_level'], (int) $p['thirst_level']) <= 10) {
                $findings[] = "{$local->format('H:i')} escalation {$p['escalation_level']} (hunger {$p['hunger_level']}, thirst {$p['thirst_level']})";
            }
            $next = tfhNextAction($s, Carbon::now(), $stepsDone);
            if ($next === null) {
                break;
            }
            [$label, $uri, $body] = $next;
            [$code, $json] = tfhCall($child, 'POST', $uri, $body);
            $counts[$label] = ($counts[$label] ?? 0) + 1;
            $actedAt[] = $local->hour;
            if ($label === 'steps') {
                $stepsDone = true;
            }
            if ($code !== 200) {
                $findings[] = "{$local->format('H:i')} {$label} offered by the state but refused: {$code} ".($json['reason'] ?? $json['message'] ?? '');
                break;
            }
            if (in_array($json['status'] ?? null, ['rejected', 'refused'], true)) {
                $findings[] = "{$local->format('H:i')} {$label} answered {$json['status']}";
                break;
            }
        }
    }

    foreach (PushNotification::where('pet_id', $pet->id)->get() as $push) {
        $type = $push->type instanceof BackedEnum ? $push->type->value : (string) $push->type;
        if ($type === 'critical_alert' && (string) $push->metric === 'hygiene') {
            continue; // a fresh mess drops hygiene to 0 % at once — its push is the phase-2 alert by design
        }
        if (in_array($type, ['critical_alert', 'parent_intervention_alarm', 'illness_triggered', 'game_over_virtual_shelter'], true)) {
            $findings[] = "push {$type} ({$push->metric})";
        }
    }

    expect($findings)->toBe([])
        ->and($counts['feed'] ?? 0)->toBeGreaterThanOrEqual(2)
        ->and($counts['water'] ?? 0)->toBeGreaterThanOrEqual(1)
        ->and($counts['steps'] ?? 0)->toBe(1)
        ->and(collect($actedAt)->every(fn (int $h) => $h >= 7 && $h < 21))->toBeTrue();

    $pet->refresh();
    expect($pet->is_game_over)->toBeFalsy()
        ->and($pet->is_ill)->toBeFalsy()
        ->and((int) $pet->hunger_level)->toBeGreaterThan(10)
        ->and((int) $pet->thirst_level)->toBeGreaterThan(10)
        ->and(DB::table('activities_log')->where('pet_id', $pet->id)->count())->toBeGreaterThan(0);
});
