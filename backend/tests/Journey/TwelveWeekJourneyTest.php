<?php

use App\Models\ChallengeCertificate;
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
| Twelve-week journey — an attentive child, a dog and a cat (child review 2026-12-06)
|--------------------------------------------------------------------------
| David 2026-12-06: »pregled celotne aplikacije kot otrok v 12 tednih, da najdemo
| hrošče, kot je predenje psa«. Two families, each with one paid 12-week challenge —
| a Labrador puppy (2 months, behaviour events on) and a Maine Coon kitten (3 months,
| brushed) — live through 85 days of the real decay tick (every 5 min — production ticks
| every minute, and a gap over 5 min counts as a scheduler outage) and the child API.
| Every half hour while awake (07:00–20:59, Europe/Ljubljana) the child reads `GET /api/child/pet`
| and does what the state offers, the way the app's buttons would:
| clean / tidy, feed, water, take out (puppy), steps (dog, 17:00), wand play, scoop,
| litter change, brushing, scratching (cat).
|
| What a child must never meet (each is a bug of the kind »pes prede«):
|  1. a server error, or the state offering an action the server then refuses;
|  2. an attentive child's pet falling ill, reaching the escalation ladder or game over;
|  3. a push of the other species (a cat told to walk / take out, a dog to play the wand or scoop);
|  4. a life stage going backwards;
|  5. no certificate row after the 84 program days.
| Findings are collected and reported together (one failing list), not one by one.
|
| ~85 simulated days take far longer than a 20-minute CI shard: the test runs only with
| PETPREP_JOURNEY=1 — in its own workflow (.github/workflows/journey.yml: PRs that touch
| it, and Actions → Run workflow), locally:
| PETPREP_JOURNEY=1 php artisan test tests/Journey/TwelveWeekJourneyTest.php
| (PETPREP_JOURNEY_DAYS shortens the run, PETPREP_JOURNEY_PROFILE_DAYS=1,28 prints where a
| tick and a state read spend their SQL time on those days).
|
| It lives in tests/Journey (outside the phpunit suites) with DatabaseTruncation instead of
| RefreshDatabase: inside one test-long transaction the pets rows are updated ~25,000 times
| and their dead versions can never be vacuumed, so every `pets` query got slower day by day
| (day 1 ~1 ms, day 28 ~35 ms per lookup) — a test artefact, not production behaviour.
*/

require_once __DIR__.'/JourneySupport.php';

beforeEach(function () {
    seedLifeStageData();
    config(['push.enabled' => true]);
    Queue::fake();
});

afterEach(function () {
    Carbon::setTestNow();
});

/** @return array{0: User, 1: Pet} */
function twjFamily(string $name, array $petAttributes): array
{
    $parent = User::factory()->parent()->create(['timezone' => TWJ_TZ]);
    $child = User::factory()->child()->create(['parent_id' => $parent->id, 'name' => $name]);
    setQuietHours(['parent_id' => $parent->id, 'bedtime_start' => '21:00', 'bedtime_end' => '07:00']);
    $pet = Pet::factory()->purchased()->create(['user_id' => $child->id, 'born_at' => now()] + $petAttributes);
    PetContract::create(['pet_id' => $pet->id, 'user_id' => $child->id, 'signature_format' => 'svg_path', 'signature' => 'M1 1 L2 2', 'signed_at' => now()]);

    return [$child, $pet->fresh()];
}

it('lets an attentive child care for a dog and a cat for 12 weeks without meeting a bug', function () {
    $began = microtime(true);
    $start = Carbon::parse('2026-11-02 08:00', TWJ_TZ)->utc();
    Carbon::setTestNow($start);

    [$dogChild, $dog] = twjFamily('Ana', ['breed_type' => 'labrador_retriever', 'arrival_age_months' => 2, 'origin' => 'bought', 'behaviour_events_enabled' => true]);
    [$catChild, $cat] = twjFamily('Mia', ['breed_type' => 'maine_coon', 'arrival_age_months' => 3, 'origin' => 'bought']);
    expect($cat->species->value)->toBe('cat')->and($dog->species->value)->toBe('dog');

    $families = ['dog' => [$dogChild, $dog], 'cat' => [$catChild, $cat]];
    $findings = [];
    $counts = [];
    $stages = ['dog' => [], 'cat' => []];
    $steps = ['dog' => [], 'cat' => []];
    $find = function (string $species, string $what) use (&$findings): void {
        $key = $species.' '.$what;
        if (! isset($findings[$key])) {
            $findings[$key] = Carbon::now()->setTimezone(TWJ_TZ)->format('Y-m-d H:i').' '.$key;
            fwrite(STDERR, "[12 weeks] finding: {$findings[$key]}\n");
        }
    };

    $days = (int) (getenv('PETPREP_JOURNEY_DAYS') ?: 85);
    $profileDays = array_map('intval', array_filter(explode(',', (string) getenv('PETPREP_JOURNEY_PROFILE_DAYS'))));
    $end = $start->copy()->addDays($days);
    $spent = ['tick' => 0.0, 'state' => 0.0, 'action' => 0.0];
    // The production loop ticks every minute; a gap longer than
    // BehaviourEventService::OUTAGE_TOLERANCE_SECONDS (5 min) counts as a scheduler
    // outage (bladder clock restarts, nothing made up) — so tick every 5 minutes.
    for ($hour = $start->copy(); $hour->lessThan($end); $hour->addMinutes(TWJ_TICK_MINUTES)) {
        Carbon::setTestNow($hour);
        $t0 = microtime(true);
        Artisan::call('pets:process-decay');
        $spent['tick'] += microtime(true) - $t0;
        $local = $hour->copy()->setTimezone(TWJ_TZ);
        $day = (int) $start->copy()->setTimezone(TWJ_TZ)->startOfDay()->diffInDays($local->copy()->startOfDay());
        if ($local->hour === 12 && $local->minute === 0 && in_array($day, $profileDays, true)) {
            twjProfile("day {$day} tick", fn () => Artisan::call('pets:process-decay'));
            foreach ($families as $species => [$child]) {
                twjProfile("day {$day} {$species} GET state", fn () => twjCall($child, 'GET', '/api/child/pet'));
            }
        }
        if ($local->hour === 0 && $local->minute === 0 && $local->dayOfWeekIso === 1) {
            $rows = fn (string $table) => DB::table($table)->count();
            fwrite(STDERR, sprintf("[12 weeks] %s — %d s (tick %d, state %d, actions %d); rows: activities %d, routines %d, hygiene %d, pushes %d, sessions %d, queued jobs %d\n",
                $local->toDateString(), (int) (microtime(true) - $began), (int) $spent['tick'], (int) $spent['state'], (int) $spent['action'],
                $rows('activities_log'), $rows('pet_daily_routines'), $rows('pet_hygiene_events'), $rows('push_notifications'), $rows('pet_care_sessions'),
                array_sum(array_map('count', Queue::pushedJobs()))));
        }
        if ($local->hour < 7 || $local->hour >= 21) {
            continue;
        }
        foreach ($families as $species => [$child, $pet]) {
            // An attentive child looks every half hour: the dog at :10 / :40, the cat at :20 / :50.
            if (! in_array($local->minute, $species === 'dog' ? [10, 40] : [20, 50], true)) {
                continue;
            }
            Carbon::setTestNow($hour);
            for ($i = 0; $i < 8; $i++) {
                $t0 = microtime(true);
                [$code, $s] = twjCall($child, 'GET', '/api/child/pet');
                $spent['state'] += microtime(true) - $t0;
                if ($code !== 200) {
                    $find($species, "GET /api/child/pet → {$code}");
                    break;
                }
                $p = $s['pet'];
                if ($p['is_game_over'] ?? false) {
                    $find($species, 'game over');
                    break 2;
                }
                if ($p['is_ill'] ?? false) {
                    $find($species, 'ill (attentive child)');
                }
                // A fresh mess drops hygiene to 0 % at once — its »clean now« push is the
                // phase-2 critical alert by design (PRODUCT_SPEC §5 / §8). Hunger or thirst
                // at the critical threshold is what an attentive child must never see.
                if ((int) ($p['escalation_level'] ?? 0) >= 2 && min((int) $p['hunger_level'], (int) $p['thirst_level']) <= 10) {
                    $find($species, "escalation level {$p['escalation_level']} (hunger {$p['hunger_level']} %, thirst {$p['thirst_level']} %)");
                }
                $stage = $p['life_stage'] ?? null;
                if ($stage !== null && end($stages[$species]) !== $stage) {
                    $stages[$species][] = $stage;
                }
                $next = twjNextAction($child, $s, $species, $steps[$species]);
                if ($next === null) {
                    break;
                }
                [$label, $run] = $next;
                $t0 = microtime(true);
                [$code, $json] = $run();
                $spent['action'] += microtime(true) - $t0;
                $counts[$species][$label] = ($counts[$species][$label] ?? 0) + 1;
                if ($code >= 500) {
                    $find($species, "{$label} → {$code}");
                } elseif ($code !== 200) {
                    $find($species, "{$label} offered by the state but refused: {$code} ".($json['reason'] ?? $json['message'] ?? ''));
                    break;
                } elseif (in_array($json['status'] ?? null, ['rejected', 'refused'], true)) {
                    $find($species, "{$label} answered {$json['status']} ".json_encode($json['result'] ?? $json['reason'] ?? null));
                    break;
                }
            }
        }
    }

    $order = ['puppy', 'young', 'adult', 'senior'];
    foreach ($stages as $species => $seen) {
        $idx = array_map(fn ($s) => array_search($s, $order, true), $seen);
        $sorted = $idx;
        sort($sorted);
        if ($idx !== $sorted || count(array_unique($seen)) !== count($seen)) {
            $findings[] = "{$species} life stages went back: ".implode(' → ', $seen);
        }
    }

    $dogOnly = ['walk_reminder', 'take_out_reminder', 'command_learned'];
    $catOnly = ['play_reminder', 'litter_reminder'];
    foreach (['dog' => [$dog, $catOnly], 'cat' => [$cat, $dogOnly]] as $species => [$pet, $foreign]) {
        $pushes = PushNotification::where('pet_id', $pet->id)->get();
        $typeOf = fn ($t) => $t instanceof BackedEnum ? $t->value : (string) $t;
        $types = $pushes->map(fn ($p) => $typeOf($p->type));
        foreach ($types->countBy() as $type => $n) {
            if (in_array($type, $foreign, true)) {
                $findings[] = "{$species} got {$n}× the other species' push {$type}";
            }
        }
        foreach ($pushes as $push) {
            $type = $typeOf($push->type);
            $metric = (string) $push->metric;
            if ($type === 'critical_alert' && $metric === 'hygiene') {
                continue; // the mess push (see above)
            }
            if (in_array($type, ['critical_alert', 'parent_intervention_alarm', 'illness_triggered', 'game_over_virtual_shelter'], true)) {
                $findings[] = Carbon::parse($push->created_at)->setTimezone(TWJ_TZ)->format('Y-m-d H:i')." {$species} (attentive child) got {$type} ({$metric})";
            }
        }
        // What led to each parent alarm: the pet's log and messes in the 3 hours before it.
        $local = fn ($at) => Carbon::parse($at)->setTimezone(TWJ_TZ)->format('m-d H:i');
        foreach (PushNotification::where('pet_id', $pet->id)->where('type', 'parent_intervention_alarm')->orderBy('created_at')->get() as $push) {
            $type = $push->type instanceof BackedEnum ? $push->type->value : (string) $push->type;
            $at = Carbon::parse($push->created_at);
            $log = DB::table('activities_log')->where('pet_id', $pet->id)->whereBetween('created_at', [$at->copy()->subHours(3), $at])->orderBy('created_at')
                ->get()->map(fn ($r) => $local($r->created_at).' '.$r->activity_type.'='.$r->value)->implode(', ');
            $messes = DB::table('pet_hygiene_events')->where('pet_id', $pet->id)->whereBetween('scheduled_at', [$at->copy()->subHours(3), $at])->orderBy('scheduled_at')
                ->get()->map(fn ($r) => $local($r->scheduled_at).' '.$r->kind.'/'.$r->status.($r->cleaned_at ? ' cleaned '.$local($r->cleaned_at) : ''))->implode(', ');
            fwrite(STDERR, "[12 weeks] {$species} {$type} ({$push->metric}) at {$local($at)}; log: {$log}; messes: {$messes}\n");
        }
        $certificate = ChallengeCertificate::where('pet_id', $pet->id)->first();
        if ($certificate === null && $days >= 85) {
            $findings[] = "{$species}: no certificate row after {$days} days";
        }
        fwrite(STDERR, "\n[12 weeks] {$species}: stages ".implode(' → ', $stages[$species])
            .'; certificate '.($certificate === null ? 'none' : ($certificate->outcome->value ?? $certificate->outcome).' '.$certificate->care_score)
            .'; actions '.json_encode($counts[$species] ?? [])
            .'; pushes '.json_encode($types->countBy()->all())."\n");
    }

    fwrite(STDERR, "[12 weeks] findings:\n".implode("\n", array_values($findings))."\n");
    expect(array_values($findings))->toBe([]);
})->skip(getenv('PETPREP_JOURNEY') !== '1', 'long simulation — runs in .github/workflows/journey.yml (PETPREP_JOURNEY=1)');
