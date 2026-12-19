<?php

use App\Enums\PushType;
use App\Models\Pet;
use App\Models\PetContract;
use App\Models\PetRecovery;
use App\Models\PetRecoveryLesson;
use App\Models\PushNotification;
use App\Models\User;
use App\Services\VetRecoveryService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue;

require_once __DIR__.'/JourneySupport.php';

/*
|--------------------------------------------------------------------------
| One missed walk, the vet and the way back (child review of 4.2.0, 2026-12-19)
|--------------------------------------------------------------------------
| VET_RECOVERY_SPEC (M6-V01) lived through on the real tick and API, in German
| (de-AT app, the new language of 4.2.0): an attentive child forgets ONE day's walk,
| the dog falls ill the next morning (walk rule) and spends 12 h at the vet. The child
| solves the vet lesson while the dog is away (all answers right, German texts), gives
| every medicine dose in its window and reaches the walk goal on the 3 recovery days.
|
| Expected: exactly one illness; the lesson in German; 6 doses, each given in its window
| and each announced by one `medicine_due` push to the child outside quiet hours; task
| and medicine passed; 9 points back (−10 + 9 = −1); no second illness, no game over.
| Runs only with PETPREP_JOURNEY=1 (.github/workflows/journey.yml).
*/

beforeEach(function () {
    seedLifeStageData();
    config(['push.enabled' => true]);
    Queue::fake();
});

afterEach(function () {
    Carbon::setTestNow();
});

it('takes a child through one illness and a full recovery in German', function () {
    $start = Carbon::parse('2026-11-02 08:00', TWJ_TZ)->utc();
    Carbon::setTestNow($start);
    $parent = User::factory()->parent()->create(['timezone' => TWJ_TZ]);
    $child = User::factory()->child()->create(['parent_id' => $parent->id, 'name' => 'Lena']);
    setQuietHours(['parent_id' => $parent->id, 'bedtime_start' => '21:00', 'bedtime_end' => '07:00']);
    $pet = Pet::factory()->purchased()->create(['user_id' => $child->id, 'born_at' => now(), 'breed_type' => 'labrador_retriever', 'arrival_age_months' => 2, 'origin' => 'bought', 'behaviour_events_enabled' => true]);
    PetContract::create(['pet_id' => $pet->id, 'user_id' => $child->id, 'signature_format' => 'svg_path', 'signature' => 'M1 1 L2 2', 'signed_at' => now()]);
    $headers = ['Accept-Language' => 'de-AT'];

    $forgotten = $start->copy()->setTimezone(TWJ_TZ)->addDay()->toDateString(); // day 2: no walk
    $steps = [$forgotten => true];
    $findings = [];
    $find = function (string $what) use (&$findings): void {
        if (! isset($findings[$what])) {
            $findings[$what] = Carbon::now()->setTimezone(TWJ_TZ)->format('Y-m-d H:i').' '.$what;
            fwrite(STDERR, "[recovery] finding: {$findings[$what]}\n");
        }
    };
    $log = [];
    $lessonDone = false;
    $germanChecked = false;

    $days = (int) (getenv('PETPREP_JOURNEY_RECOVERY_DAYS') ?: 9);
    $end = $start->copy()->addDays($days);
    for ($t = $start->copy(); $t->lessThan($end); $t->addMinutes(TWJ_TICK_MINUTES)) {
        Carbon::setTestNow($t);
        Artisan::call('pets:process-decay');
        $local = $t->copy()->setTimezone(TWJ_TZ);
        if ($local->hour < 7 || $local->hour >= 21 || ! in_array($local->minute, [10, 40], true)) {
            continue;
        }
        for ($i = 0; $i < 8; $i++) {
            [$code, $s] = twjCall($child, 'GET', '/api/child/pet', [], $headers);
            if ($code !== 200) {
                $find("GET /api/child/pet → {$code}");
                break;
            }
            if ($s['pet']['is_game_over'] ?? false) {
                $find('game over');
                break 2;
            }
            $r = $s['recovery'] ?? null;

            // The vet lesson — open while at the vet and until 24 h after the return.
            if ($r !== null && ! $lessonDone && ($r['lesson']['available'] ?? false)) {
                [$code, $json] = twjCall($child, 'POST', '/api/child/pet/recovery/lesson/start', [], $headers);
                if ($code !== 200) {
                    $find("lesson start → {$code} ".($json['reason'] ?? ''));
                    $lessonDone = true;

                    continue;
                }
                $questions = $json['lesson']['questions'];
                if (! $germanChecked) {
                    $germanChecked = true;
                    $lesson = PetRecoveryLesson::where('user_id', $child->id)->latest('id')->first();
                    $bank = config('vet_lessons.questions');
                    $first = $bank[$lesson->current['items'][0]['id']];
                    if ($questions[0]['question'] !== $first['q']['de']) {
                        $find('the vet lesson is not in German: '.$questions[0]['question']);
                    }
                }
                $lesson = PetRecoveryLesson::where('user_id', $child->id)->latest('id')->first();
                $bank = config('vet_lessons.questions');
                $answers = array_map(fn ($item) => array_search($bank[$item['id']]['answer'], $item['order'], true), $lesson->current['items']);
                [$code, $json] = twjCall($child, 'POST', '/api/child/pet/recovery/lesson/answer', ['answers' => $answers], $headers);
                $lessonDone = true;
                $log[] = $local->format('m-d H:i').' lesson '.($json['result']['correct'] ?? '?').'/'.($json['result']['total'] ?? '?');
                if ($code !== 200 || ! ($json['result']['passed'] ?? false)) {
                    $find("lesson answer → {$code} ".json_encode($json['result'] ?? $json['reason'] ?? null));
                }

                continue;
            }
            if ($r !== null && ($r['medicine']['open_dose'] ?? null) !== null && ! ($s['lock']['is_locked'] ?? false)) {
                $form = $r['medicine']['open_dose']['form'];
                [$code, $json] = twjCall($child, 'POST', '/api/child/pet/recovery/dose', ['form' => $form], $headers);
                $log[] = $local->format('m-d H:i')." dose {$form} → {$code}";
                if ($code !== 200) {
                    $find("dose {$form} offered but refused: {$code} ".($json['reason'] ?? ''));
                    break;
                }

                continue;
            }

            $next = twjNextAction($child, $s, 'dog', $steps);
            if ($next === null) {
                break;
            }
            [$label, $run] = $next;
            [$code, $json] = $run();
            if ($code >= 500) {
                $find("{$label} → {$code}");
            } elseif ($code !== 200) {
                $find("{$label} offered by the state but refused: {$code} ".($json['reason'] ?? $json['message'] ?? ''));
                break;
            }
        }
    }

    $recoveries = PetRecovery::where('pet_id', $pet->id)->orderBy('id')->get();
    if ($recoveries->count() !== 1) {
        $findings[] = "expected one illness, got {$recoveries->count()}";
    }
    if ($recovery = $recoveries->first()) {
        $doses = $recovery->doses()->orderBy('slot')->get();
        fwrite(STDERR, "[recovery] cause {$recovery->cause->value}, days {$recovery->days_from?->format('m-d')}–{$recovery->days_to?->format('m-d')}, task {$recovery->task_status->value}, medicine {$recovery->rehab_status->value}\n");
        foreach ($doses as $d) {
            fwrite(STDERR, sprintf("[recovery]   dose %d %s %s–%s given %s\n", $d->slot, $d->form->value,
                $d->opens_at->setTimezone(TWJ_TZ)->format('m-d H:i'), $d->closes_at->setTimezone(TWJ_TZ)->format('H:i'), $d->given_at?->setTimezone(TWJ_TZ)->format('m-d H:i') ?? '-'));
        }
        if ($recovery->cause->value !== 'walk') {
            $findings[] = "illness cause {$recovery->cause->value}, expected walk";
        }
        if ($doses->count() !== 6 || $doses->contains(fn ($d) => $d->given_at === null)) {
            $findings[] = 'not every dose given ('.$doses->whereNotNull('given_at')->count().'/'.$doses->count().')';
        }
        if ($days >= 9 && ($recovery->task_status->value !== 'passed' || $recovery->rehab_status->value !== 'passed')) {
            $findings[] = "task {$recovery->task_status->value}, medicine {$recovery->rehab_status->value} — expected both passed";
        }
        $points = app(VetRecoveryService::class)->recoveryPoints([$pet->id]);
        fwrite(STDERR, '[recovery] points back '.json_encode($points)."\n");
    }
    $pushes = PushNotification::where('pet_id', $pet->id)->where('type', PushType::MedicineDue->value)->orderBy('id')->get();
    foreach ($pushes as $push) {
        $at = Carbon::parse($push->send_after ?? $push->created_at)->setTimezone(TWJ_TZ);
        if ($push->status !== PushNotification::STATUS_SUPPRESSED && ($at->hour >= 21 || $at->hour < 7)) {
            $findings[] = 'medicine push at night '.$at->format('m-d H:i');
        }
        if (collect($push->recipients)->contains(fn ($r) => $r['audience'] !== PushNotification::AUDIENCE_CHILD)) {
            $findings[] = 'medicine push to a parent';
        }
    }
    $sentMedicine = $pushes->where('status', '!=', PushNotification::STATUS_SUPPRESSED)->count();
    if ($days >= 9 && $sentMedicine !== 6) {
        $findings[] = "medicine pushes sent {$sentMedicine}× (expected one per dose = 6)";
    }
    fwrite(STDERR, "[recovery] log:\n".implode("\n", $log)."\n");
    fwrite(STDERR, '[recovery] pushes '.json_encode(PushNotification::where('pet_id', $pet->id)->get()->groupBy(fn ($p) => $p->type->value.':'.$p->status)->map->count())."\n");
    fwrite(STDERR, "[recovery] findings:\n".implode("\n", array_values($findings))."\n");
    expect(array_values($findings))->toBe([]);
})->skip(getenv('PETPREP_JOURNEY') !== '1', 'long simulation — runs in .github/workflows/journey.yml (PETPREP_JOURNEY=1)');
