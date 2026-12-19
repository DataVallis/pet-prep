<?php

use App\Models\PetCareSession;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/*
| Shared by the long journeys in tests/Journey (opt-in, .github/workflows/journey.yml):
| the API call of a child / parent, and what an attentive child does next from the state
| (TwelveWeekJourneyTest, TrialJourneyTest). Not a test file — required by them.
*/

const TWJ_TZ = 'Europe/Ljubljana';
const TWJ_TICK_MINUTES = 5;
const TWJ_CHECK_EVERY_MINUTES = 30;

/**
 * One API call as $user (child or parent); $headers e.g. the app's Accept-Language.
 *
 * @return array{0: int, 1: array<string, mixed>}
 */
function twjCall(User $user, string $method, string $uri, array $body = [], array $headers = []): array
{
    test()->actingAs($user, 'sanctum');
    $res = test()->json($method, $uri, $body, $headers);
    app('auth')->forgetGuards();

    return [$res->status(), $res->json() ?? []];
}

/** Wand moves of a child who really played (WandPlayTest::wpGoodMoves). */
function twjWandMoves(array $pounces, int $durationMs): array
{
    $moves = [];
    for ($i = 0; ($t = 500 + 2700 * $i + ($i * 389) % 500) < $durationMs; $i++) {
        $moves[] = ['t' => $t, 'away' => true];
    }
    foreach ($pounces as $p) {
        $moves[] = ['t' => min($durationMs, $p + 400), 'away' => true];
    }

    return $moves;
}

/** Strokes of a child who really rubbed (CatLitterScratchingGroomingTest::ccStrokes). */
function twjStrokes(int $durationMs, int $count): array
{
    $strokes = [];
    for ($i = 0; $i < $count; $i++) {
        $strokes[] = ['t' => min($durationMs, 300 + intdiv($i * ($durationMs - 600), max(1, $count - 1)) + ($i * 137) % 250)];
    }

    return $strokes;
}

/**
 * The next thing the app would let the child do, from the child state — or null.
 *
 * @return array{0: string, 1: callable(): array{0: int, 1: array<string, mixed>}}|null
 */
function twjNextAction(User $child, array $s, string $species, array &$doneSteps): ?array
{
    if (($s['lock']['is_locked'] ?? false) || ($s['sleep']['asleep'] ?? false)) {
        return null;
    }
    $now = Carbon::now();
    $local = $now->copy()->setTimezone(TWJ_TZ);
    $post = fn (string $uri, array $body = []) => fn () => twjCall($child, 'POST', $uri, $body);

    if ($species === 'dog' && ($s['behaviour']['can_resolve_chewing'] ?? false)) {
        return ['resolve-chewing', $post('/api/child/pet/resolve-chewing')];
    }
    if ($species === 'cat' && ($s['scratching']['can_start'] ?? false)) {
        return ['scratching', function () use ($child) {
            [$code, $json] = twjCall($child, 'POST', '/api/child/pet/scratching/start');
            if ($code !== 200 || ! isset($json['session']['id'])) {
                return [$code, $json];
            }
            $land = (int) $json['session']['land_at_ms'];
            Carbon::setTestNow(now()->addMilliseconds($land + 1500));

            return twjCall($child, 'POST', '/api/child/pet/scratching/finish', ['session_id' => $json['session']['id'], 'praise_ms' => $land + 1200]);
        }];
    }
    if ($species === 'cat' && ($s['litter']['can_scoop'] ?? false)) {
        return ['litter/scoop', $post('/api/child/pet/litter/scoop')];
    }
    if (($s['pet']['needs_cleaning'] ?? false) === true) {
        return ['clean', $post('/api/child/pet/clean')];
    }
    if ($s['feeding']['can_feed'] ?? false) {
        return ['feed', $post('/api/child/pet/feed')];
    }
    if ($s['water']['can_water'] ?? false) {
        return ['water', $post('/api/child/pet/water')];
    }
    if ($species === 'dog' && ($s['behaviour']['can_take_out'] ?? false)) {
        $due = $s['behaviour']['take_out']['next_due_at'] ?? null;
        if ($due !== null && Carbon::parse($due)->lessThanOrEqualTo($now->copy()->addMinutes(TWJ_CHECK_EVERY_MINUTES + 10))) {
            return ['take-out', $post('/api/child/pet/take-out')];
        }
    }
    $day = $local->toDateString();
    if ($species === 'dog' && $local->hour >= 17 && ! isset($doneSteps[$day]) && isset($s['steps']['goal'])) {
        $doneSteps[$day] = true;

        return ['steps', $post('/api/child/pet/steps', ['steps_today' => (int) $s['steps']['goal'] + 300, 'source' => 'healthkit', 'recorded_at' => $now->toIso8601String()])];
    }
    if ($species === 'cat' && ($s['wand']['can_start'] ?? false)) {
        return ['wand', function () use ($child) {
            [$code, $json] = twjCall($child, 'POST', '/api/child/pet/wand/start');
            if ($code !== 200 || ! isset($json['session']['id'])) {
                return [$code, $json];
            }
            $id = $json['session']['id'];
            $pounces = PetCareSession::where('public_id', $id)->first()?->schedule['pounces_ms'] ?? [];
            $ms = (int) ($json['session']['duration_ms'] ?? 60000);
            Carbon::setTestNow(now()->addMilliseconds($ms));

            return twjCall($child, 'POST', '/api/child/pet/wand/finish', ['session_id' => $id, 'moves' => twjWandMoves($pounces, $ms)]);
        }];
    }
    foreach (['litter-change' => $s['litter']['change'] ?? null, 'grooming' => $s['grooming'] ?? null] as $kind => $block) {
        if (($block['can_start'] ?? false) === true) {
            return [$kind, function () use ($child, $kind) {
                [$code, $json] = twjCall($child, 'POST', "/api/child/pet/{$kind}/start");
                if ($code !== 200 || ! isset($json['session']['id'])) {
                    return [$code, $json];
                }
                $session = $json['session'];
                Carbon::setTestNow(now()->addMilliseconds((int) $session['duration_ms']));

                return twjCall($child, 'POST', "/api/child/pet/{$kind}/finish", ['session_id' => $session['id'], 'strokes' => twjStrokes((int) $session['duration_ms'], (int) $session['min_strokes'] + 6)]);
            }];
        }
    }

    return null;
}

/**
 * Where one call spends its time: wall time, SQL time and the slowest statements
 * (numbers folded so one statement shape is one row). Diagnostic output only.
 */
function twjProfile(string $label, callable $run): void
{
    DB::flushQueryLog();
    DB::enableQueryLog();
    $t0 = microtime(true);
    $run();
    $wall = (microtime(true) - $t0) * 1000;
    $log = DB::getQueryLog();
    DB::disableQueryLog();
    DB::flushQueryLog();
    $groups = [];
    foreach ($log as $q) {
        $key = substr(preg_replace('/\b\d+\b/', 'N', (string) $q['query']), 0, 220);
        $groups[$key] ??= ['n' => 0, 'ms' => 0.0];
        $groups[$key]['n']++;
        $groups[$key]['ms'] += (float) $q['time'];
    }
    uasort($groups, fn ($a, $b) => $b['ms'] <=> $a['ms']);
    $sql = array_sum(array_column($groups, 'ms'));
    fwrite(STDERR, sprintf("[12 weeks] profile %s: wall %d ms, %d queries, sql %d ms\n", $label, (int) $wall, count($log), (int) $sql));
    foreach (array_slice($groups, 0, 12, true) as $key => $g) {
        fwrite(STDERR, sprintf("    %6d ms %5d× %s\n", (int) $g['ms'], $g['n'], $key));
    }
}
