<?php

use App\Enums\ChallengeStatus;
use App\Enums\PetPlan;
use App\Enums\PushType;
use App\Models\ChallengeCertificate;
use App\Models\Pet;
use App\Models\PushNotification;
use App\Models\User;
use App\Services\ChildProfileService;
use App\Services\Push\PushCopy;
use App\Support\RequestLocale;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

require_once __DIR__.'/JourneySupport.php';

/*
|--------------------------------------------------------------------------
| The 7-day trial, lived through (child + parent review of 4.2.0, 2026-12-19)
|--------------------------------------------------------------------------
| TRIAL_SPEC (M6-T01 … T03) end to end on the real tick and API, the way 4.2.0 builds
| call it (`trial_v1` and the other features in the PIN body and `X-PetPrep-Features`):
|
|  A  German parent (de-AT app), Labrador puppy born Monday 16:00. The child cares every
|     half hour (JourneySupport::twjNextAction). The trial ends, the puppy sleeps, the
|     parent gets »ends tomorrow«, the end news, +7 and +30 days, then buys on day 40
|     (purchase intent for this pet, as the app does). The puppy wakes where it stopped
|     and finishes the 12 weeks (sleep is not program time) with a certificate.
|  A2 A second child of family A, after the trial was used: its puppy is locked at birth
|     and is never bought — the purchase for A must not wake it.
|  B  A child who signs the contract late (22:30), never bought: every reminder of the
|     family's trial must reach the parent outside quiet hours and in its order
|     (»ends tomorrow« before the end news).
|  D  A trial mutt (paid breed since T1) bought on day 3: never locked, no reminders,
|     certificate after 84 days.
|  C  An old build's free mutt (no `trial_v1`): stays free and playing, no trial pushes (T2).
|
| Checked: no server error or refused offered action; no illness / game over / hunger-thirst
| alarm for the attentive children; needs, age and the program week stand still while a pet
| sleeps; the child never gets a billing push; each trial reminder once, in its window,
| never at night; every push of the run renders in all 15 languages (no raw keys); the
| parent dashboard answers 200 every evening with the expected plan status; and the
| German child / parent API answers carry no untranslated key.
| Runs only with PETPREP_JOURNEY=1 (.github/workflows/journey.yml).
*/

const TRJ_SECRET = 'trj-webhook-secret';
const TRJ_FEATURES = ['behaviour_events', 'training', 'dog_grooming', 'socialisation', 'care_tasks', 'free_breed_challenge', 'email_codes', 'trial_v1'];

beforeEach(function () {
    seedBreedConfigs();
    seedLifeStageData();
    config([
        'push.enabled' => true,
        'services.revenuecat.webhook_secret' => TRJ_SECRET,
        'services.revenuecat.accept_sandbox' => true,
        'services.revenuecat.challenge_products' => ['petprep_challenge_12w'],
        'payments.enforced' => true,
        'payments.trial_enabled' => true,
        'payments.trial_days' => 7,
    ]);
    Queue::fake();
    $this->withoutMiddleware([ThrottleRequests::class]);
});

afterEach(function () {
    Carbon::setTestNow();
});

/** @return array<string, string> */
function trjHeaders(string $locale, ?array $features = TRJ_FEATURES): array
{
    return ['Accept-Language' => $locale] + ($features === null ? [] : ['X-PetPrep-Features' => implode(',', $features)]);
}

/**
 * The parent creates a child profile and its PIN; the child logs in and signs the
 * contract (birth). Returns the child and the pet.
 *
 * @param  array<string, mixed>  $profile
 * @return array{0: User, 1: Pet, 2: array<string, mixed>}
 */
function trjNewPet(User $parent, string $name, array $profile, string $locale, ?array $features = TRJ_FEATURES): array
{
    $child = app(ChildProfileService::class)->createChild($parent, $name.Str::random(4), null);
    [$code, $pin] = twjCall($parent, 'POST', '/api/parent/generate-pin', ['child_id' => $child->id] + $profile, trjHeaders($locale, $features));
    expect($code)->toBe(200);
    test()->withHeaders(['Authorization' => '']);
    $login = test()->postJson('/api/child/pin-login', ['pin' => $pin['pin'], 'device_name' => 'Tablet'] + ($features === null ? [] : ['features' => $features]), trjHeaders($locale, $features));
    $login->assertSuccessful();
    app('auth')->forgetGuards();
    $pet = Pet::findOrFail($login->json('pet.id'));
    [$code, $json] = twjCall($child, 'POST', '/api/child/contract', ['signature_format' => 'svg_path', 'signature' => 'M10 10 L20 20'], trjHeaders($locale, $features));
    expect($code)->toBeIn([200, 201], json_encode($json));

    return [$child, $pet->fresh(), $pin];
}

/** Keys of lang files that came back untranslated (»push.trial_ending«, »child.x.y«). */
function trjRawKeys(mixed $json): array
{
    static $groups = null;
    $groups ??= array_map(fn ($f) => basename($f, '.php'), glob(lang_path('en/*.php')) ?: []);
    $found = [];
    array_walk_recursive($json, function ($v) use (&$found, $groups) {
        if (is_string($v) && preg_match('/^([a-z_]+)\.[a-z0-9_.]+$/', $v, $m) && in_array($m[1], $groups, true)) {
            $found[] = $v;
        }
    });

    return $found;
}

it('runs the 7-day trial for new families and leaves the old free mutt alone', function () {
    $began = microtime(true);
    $start = Carbon::parse('2026-12-21 16:00', TWJ_TZ)->utc(); // Monday after school
    Carbon::setTestNow($start);

    $parentOf = fn (string $locale) => tap(User::factory()->parent()->create(['timezone' => TWJ_TZ]), function (User $p) {
        setQuietHours(['parent_id' => $p->id, 'bedtime_start' => '21:00', 'bedtime_end' => '07:00']);
    });
    $puppy = fn (string $breed) => ['plan' => 'challenge', 'breed' => $breed, 'origin' => 'adopted', 'age_stage' => 'puppy', 'features' => TRJ_FEATURES];

    $findings = [];
    $find = function (string $who, string $what) use (&$findings): void {
        $key = $who.' '.$what;
        if (! isset($findings[$key])) {
            $findings[$key] = Carbon::now()->setTimezone(TWJ_TZ)->format('Y-m-d H:i').' '.$key;
            fwrite(STDERR, "[trial] finding: {$findings[$key]}\n");
        }
    };

    // A — German family, the first pet: the family's trial.
    $parentA = $parentOf('de');
    [$childA, $petA, $pinA] = trjNewPet($parentA, 'Lena', $puppy('labrador_retriever'), 'de-AT');
    expect($pinA['trial_available'] ?? null)->toBeTrue()
        ->and($petA->trial_granted)->toBeTrue()
        ->and($petA->challengeStatus())->toBe(ChallengeStatus::Trial);

    // C — an old build's free mutt (no trial_v1): T2 / §4.
    $parentC = $parentOf('sl');
    [$childC, $petC] = trjNewPet($parentC, 'Tim', ['breed' => 'mutt', 'origin' => 'adopted', 'age_stage' => 'puppy'], 'sl', null);
    expect($petC->plan)->toBe(PetPlan::Free)->and($petC->trial_granted)->toBeFalse();

    // D — a trial mutt (a paid breed for trial builds), bought on day 3.
    Carbon::setTestNow($start->copy()->addHour());
    $parentD = $parentOf('sl');
    [$childD, $petD] = trjNewPet($parentD, 'Nik', $puppy('mutt'), 'sl');
    expect($petD->plan)->toBe(PetPlan::Challenge)->and($petD->trial_granted)->toBeTrue();

    // A2 — the second child of family A the next day: no trial left, locked at birth.
    Carbon::setTestNow($start->copy()->addDay());
    [$childA2, $petA2, $pinA2] = trjNewPet($parentA, 'Jonas', $puppy('beagle'), 'de-AT');
    expect($pinA2['trial_available'] ?? null)->toBeFalse()
        ->and($petA2->isPaymentLocked())->toBeTrue();

    // B — a late contract (22:30, inside the parent's quiet hours), never bought.
    Carbon::setTestNow(Carbon::parse('2026-12-21 22:30', TWJ_TZ)->utc());
    $parentB = $parentOf('sl');
    [$childB, $petB] = trjNewPet($parentB, 'Eva', $puppy('border_collie'), 'sl');
    expect($petB->trial_granted)->toBeTrue();

    $buyA = $start->copy()->addDays(40)->setTimezone(TWJ_TZ)->setTime(18, 5)->utc();
    $buyD = $start->copy()->addDays(3)->setTimezone(TWJ_TZ)->setTime(19, 5)->utc();
    $bought = ['A' => false, 'D' => false];
    $buy = function (User $parent, Pet $pet, string $who) use ($find): void {
        [$code, $json] = twjCall($parent, 'POST', "/api/parent/pets/{$pet->id}/challenge/intent", [], trjHeaders('sl'));
        if (! in_array($code, [200, 201], true)) {
            $find($who, "purchase intent → {$code} ".json_encode($json));
        }
        app('auth')->forgetGuards();
        $res = test()->withHeaders(['Authorization' => 'Bearer '.TRJ_SECRET])->postJson('/api/webhooks/revenuecat', ['api_version' => '1.0', 'event' => [
            'id' => (string) Str::uuid(), 'type' => 'NON_RENEWING_PURCHASE', 'app_user_id' => (string) $parent->id,
            'product_id' => 'petprep_challenge_12w', 'store' => 'APP_STORE', 'environment' => 'PRODUCTION',
            'transaction_id' => 'tx-'.Str::random(8), 'purchased_at_ms' => now()->getTimestampMs(), 'expiration_at_ms' => null,
        ]]);
        test()->withHeaders(['Authorization' => '']);
        if ($res->status() !== 200) {
            $find($who, "purchase webhook → {$res->status()}");
        }
    };

    $caring = ['A' => [$childA, $petA, 'de-AT'], 'D' => [$childD, $petD, 'sl'], 'C' => [$childC, $petC, 'sl'], 'B' => [$childB, $petB, 'sl']];
    $parents = ['A' => [$parentA, 'de-AT'], 'B' => [$parentB, 'sl'], 'C' => [$parentC, 'sl'], 'D' => [$parentD, 'sl']];
    $steps = ['A' => [], 'B' => [], 'C' => [], 'D' => []];
    $counts = [];
    $sleep = []; // who => [needs, age, week] at the first sleeping look
    $wasLocked = [];

    $days = (int) (getenv('PETPREP_JOURNEY_DAYS') ?: 120);
    $end = $start->copy()->addDays($days);
    for ($t = $start->copy(); $t->lessThan($end); $t->addMinutes(TWJ_TICK_MINUTES)) {
        Carbon::setTestNow($t);
        Artisan::call('pets:process-decay');
        $local = $t->copy()->setTimezone(TWJ_TZ);
        if ($local->hour === 0 && $local->minute === 0 && $local->dayOfWeekIso === 1) {
            fwrite(STDERR, sprintf("[trial] %s — %d s\n", $local->toDateString(), (int) (microtime(true) - $began)));
        }
        if (! $bought['D'] && $t->greaterThanOrEqualTo($buyD)) {
            $buy($parentD, $petD, 'D');
            $bought['D'] = true;
        }
        if (! $bought['A'] && $t->greaterThanOrEqualTo($buyA)) {
            $buy($parentA, $petA, 'A');
            $bought['A'] = true;
            if ($petA->fresh()->isPaymentLocked()) {
                $find('A', 'still asleep after the purchase');
            }
            if (! $petA2->fresh()->isPaymentLocked()) {
                $find('A2', 'woke up from the purchase meant for its sibling');
            }
        }

        // The parent looks at the dashboard every evening at 19:30.
        if ($local->hour === 19 && $local->minute === 30) {
            foreach ($parents as $who => [$parent, $locale]) {
                [$code, $json] = twjCall($parent, 'GET', '/api/parent/dashboard', [], trjHeaders($locale));
                if ($code !== 200) {
                    $find($who, "parent dashboard → {$code}");
                } elseif (($raw = trjRawKeys($json)) !== []) {
                    $find($who, 'parent dashboard untranslated: '.implode(', ', array_slice($raw, 0, 5)));
                }
            }
        }

        if ($local->hour < 7 || $local->hour >= 21) {
            continue;
        }
        foreach ($caring as $who => [$child, $pet, $locale]) {
            if (! in_array($local->minute, ['A' => [10, 40], 'B' => [15, 45], 'C' => [20, 50], 'D' => [25, 55]][$who], true)) {
                continue;
            }
            for ($i = 0; $i < 8; $i++) {
                [$code, $s] = twjCall($child, 'GET', '/api/child/pet', [], trjHeaders($locale, $who === 'C' ? null : TRJ_FEATURES));
                if ($code !== 200) {
                    $find($who, "GET /api/child/pet → {$code}");
                    break;
                }
                if ($i === 0 && $local->hour === 12 && $local->minute < 30 && ($raw = trjRawKeys($s)) !== []) {
                    $find($who, 'child state untranslated: '.implode(', ', array_slice($raw, 0, 5)));
                }
                $p = $s['pet'];
                $locked = (bool) ($s['lock']['is_locked'] ?? false);
                $reason = $s['lock']['reason'] ?? null;
                if ($p['is_game_over'] ?? false) {
                    $find($who, 'game over');
                    break 2;
                }
                if ($p['is_ill'] ?? false) {
                    $find($who, 'ill (attentive child)');
                }
                if ((int) ($p['escalation_level'] ?? 0) >= 2 && min((int) $p['hunger_level'], (int) $p['thirst_level']) <= 10) {
                    $find($who, "escalation level {$p['escalation_level']} (hunger {$p['hunger_level']} %, thirst {$p['thirst_level']} %)");
                }
                if ($who === 'C' && $locked) {
                    $find('C', "the old free mutt got locked ({$reason})");
                }
                if ($locked && $reason === 'payment_required') {
                    $now = [(int) $p['hunger_level'], (int) $p['thirst_level'], (int) $p['hygiene_level'], $p['age_label'] ?? $p['age_months'] ?? null, $s['challenge']['week'] ?? $s['program']['week'] ?? null];
                    $sleep[$who] ??= $now;
                    if ($sleep[$who] !== $now) {
                        $find($who, 'changed while asleep: '.json_encode($sleep[$who]).' → '.json_encode($now));
                        $sleep[$who] = $now;
                    }
                    $wasLocked[$who] = true;
                    break;
                }
                if (($wasLocked[$who] ?? false) && ! $locked) {
                    $wasLocked[$who] = false;
                    // The first look after the purchase comes a few minutes later: allow that much normal decay.
                    $woke = [(int) $p['hunger_level'], (int) $p['thirst_level'], (int) $p['hygiene_level']];
                    if (isset($sleep[$who]) && max(array_map(fn ($a, $b) => abs($a - $b), $woke, array_slice($sleep[$who], 0, 3))) > 3) {
                        $find($who, 'woke with other needs than it fell asleep with: '.json_encode(array_slice($sleep[$who], 0, 3)).' → '.json_encode($woke));
                    }
                }
                $next = twjNextAction($child, $s, 'dog', $steps[$who]);
                if ($next === null) {
                    break;
                }
                [$label, $run] = $next;
                [$code, $json] = $run();
                $counts[$who][$label] = ($counts[$who][$label] ?? 0) + 1;
                if ($code >= 500) {
                    $find($who, "{$label} → {$code}");
                } elseif ($code !== 200) {
                    $find($who, "{$label} offered by the state but refused: {$code} ".($json['reason'] ?? $json['message'] ?? ''));
                    break;
                } elseif (in_array($json['status'] ?? null, ['rejected', 'refused'], true)) {
                    $find($who, "{$label} answered {$json['status']} ".json_encode($json['result'] ?? $json['reason'] ?? null));
                    break;
                }
            }
        }
    }

    // ── After the run ────────────────────────────────────────────────────────
    $local = fn ($at) => Carbon::parse($at)->setTimezone(TWJ_TZ);
    $typeOf = fn ($t) => $t instanceof BackedEnum ? $t->value : (string) $t;
    $billing = [PushType::TrialEnding->value, PushType::TrialFollowUp->value, PushType::UpgradeReminder->value, PushType::ChapterWish->value];
    $pets = ['A' => $petA, 'A2' => $petA2, 'B' => $petB, 'C' => $petC, 'D' => $petD];
    foreach ($pets as $who => $pet) {
        $pet = $pet->fresh();
        $pushes = PushNotification::where('pet_id', $pet->id)->orderBy('id')->get();
        foreach ($pushes as $push) {
            $type = $typeOf($push->type);
            $at = $local($push->send_after ?? $push->created_at);
            foreach ($push->recipients as $r) {
                if ($r['audience'] === PushNotification::AUDIENCE_CHILD && (in_array($type, $billing, true) || $type === PushType::PaymentRequired->value)) {
                    $findings[] = "{$who}: the child got the billing push {$type} ({$push->metric})";
                }
            }
            if (($type === PushType::TrialEnding->value || $type === PushType::TrialFollowUp->value || $type === PushType::PaymentRequired->value)
                && $push->status !== PushNotification::STATUS_SUPPRESSED && ($at->hour >= 21 || $at->hour < 7)) {
                $findings[] = "{$who}: {$type} ({$push->metric}) goes out at night ".$at->format('m-d H:i');
            }
            // Every push of the run must render in every language for both audiences.
            foreach (RequestLocale::supported() as $lang) {
                foreach (array_unique(array_column($push->recipients, 'audience')) as $audience) {
                    $body = PushCopy::body($push->type, $push->metric, $audience, $lang, null, ['time' => '21:00'], $pet->species);
                    if ($body === '' || preg_match('/^push\./', $body) || str_contains($body, ' push.')) {
                        $findings[] = "{$who}: {$type}/{$push->metric} has no {$lang} {$audience} text ({$body})";
                    }
                }
            }
        }
        $byType = $pushes->groupBy(fn ($p) => $typeOf($p->type).($p->metric !== null ? ':'.$p->metric : ''))->map->count()->all();
        $sent = fn (string $type, ?string $metric = null) => $pushes->filter(fn ($p) => $typeOf($p->type) === $type && ($metric === null || $p->metric === $metric) && $p->status !== PushNotification::STATUS_SUPPRESSED)->values();
        $trialEnd = $pet->trial_ends_at;

        if (in_array($who, ['A', 'B'], true) && $days >= 40) {
            $ending = $sent(PushType::TrialEnding->value);
            $endNews = $sent(PushType::PaymentRequired->value, 'trial_ended');
            $f7 = $sent(PushType::TrialFollowUp->value, '7');
            $f30 = $sent(PushType::TrialFollowUp->value, '30');
            foreach (['»ends tomorrow«' => $ending, 'the end news' => $endNews, '+7 days' => $f7, '+30 days' => $f30] as $what => $list) {
                if ($list->count() !== 1) {
                    $findings[] = "{$who}: {$what} sent {$list->count()}× (expected once)";
                }
            }
            $when = fn ($list) => $list->first() ? Carbon::parse($list->first()->send_after ?? $list->first()->created_at) : null;
            if ($when($ending) && $trialEnd && ! $when($ending)->lessThanOrEqualTo($trialEnd)) {
                $findings[] = "{$who}: »ends tomorrow« reaches the parent ".$local($when($ending))->format('m-d H:i').', after the trial ended '.$local($trialEnd)->format('m-d H:i');
            }
            if ($when($ending) && $when($endNews) && $when($ending)->greaterThan($when($endNews))) {
                $findings[] = "{$who}: »ends tomorrow« arrives after the end news";
            }
        }
        if (in_array($who, ['C', 'D', 'A2'], true)) {
            foreach ([PushType::TrialEnding->value, PushType::TrialFollowUp->value] as $type) {
                if ($sent($type)->isNotEmpty()) {
                    $findings[] = "{$who}: got {$type} without a running trial of its own";
                }
            }
        }
        if ($who === 'A' && $bought['A'] && $pushes->contains(fn ($p) => in_array($typeOf($p->type), [PushType::TrialFollowUp->value, PushType::TrialEnding->value], true) && Carbon::parse($p->created_at)->greaterThan($buyA))) {
            $findings[] = 'A: a trial reminder after the purchase';
        }
        if ($who === 'C' && ($pet->plan !== PetPlan::Free || $pet->payment_locked_at !== null)) {
            $findings[] = 'C: the old free mutt is no longer free and playing';
        }

        $certificate = ChallengeCertificate::where('pet_id', $pet->id)->first();
        $expectCert = ($who === 'D' && $days >= 85) || ($who === 'A' && $days >= 120);
        if ($expectCert && $certificate === null) {
            $findings[] = "{$who}: no certificate after {$days} days (status ".($pet->challengeStatus()?->value ?? 'none').')';
        }
        if (in_array($who, ['B', 'A2', 'C'], true) && $certificate !== null) {
            $findings[] = "{$who}: has a certificate it never earned";
        }
        fwrite(STDERR, "\n[trial] {$who}: plan {$pet->plan->value}, status ".($pet->challengeStatus()?->value ?? '-')
            .', trial ends '.($trialEnd ? $local($trialEnd)->format('m-d H:i') : '-')
            .', certificate '.($certificate === null ? 'none' : (($certificate->outcome->value ?? $certificate->outcome).' '.$certificate->care_score))
            .'; actions '.json_encode($counts[$who] ?? [])
            .'; pushes '.json_encode($byType)."\n");
    }

    fwrite(STDERR, "[trial] findings:\n".implode("\n", array_values($findings))."\n");
    expect(array_values($findings))->toBe([]);
})->skip(getenv('PETPREP_JOURNEY') !== '1', 'long simulation — runs in .github/workflows/journey.yml (PETPREP_JOURNEY=1)');
