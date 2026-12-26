<?php

use App\Enums\ActivityType;
use App\Enums\AppFeature;
use App\Enums\CertificateOutcome;
use App\Enums\CertificateReason;
use App\Enums\FeatureMode;
use App\Enums\LifecycleEmailKind;
use App\Enums\PetStatusPeriodKind;
use App\Models\ActivityLog;
use App\Models\ChallengeCertificate;
use App\Models\DevicePushToken;
use App\Models\LifecycleEmail;
use App\Models\OutboundEmail;
use App\Models\Pet;
use App\Models\PetStatusPeriod;
use App\Models\User;
use App\Services\AppSettingsService;
use App\Services\Auth\AuthEmailComposer;
use App\Services\FamilyService;
use App\Services\Lifecycle\LifecycleEmailComposer;
use App\Services\Lifecycle\LifecycleEmailService;
use App\Services\Mail\OutboundEmailSender;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

/*
| M6-S20 — service e-mails to parents from our own server (David 2026-12-24): trial ending / ended,
| nobody cared for the pet for 24 h, challenge finished. Family zone Europe/Ljubljana (UTC+1).
*/

beforeEach(function () {
    config(['mail.default' => 'array', 'payments.enforced' => true, 'app.url' => 'https://api.petprep.si']);
    seedBreedConfigs();
    leAt('2027-01-20 09:00:00');
    leSwitch(FeatureMode::Everyone);
});

afterEach(fn () => Carbon::setTestNow());

function leAt(string $utc): void
{
    Carbon::setTestNow(Carbon::parse($utc, 'UTC'));
}

/** @param list<int> $parents */
function leSwitch(FeatureMode $mode, array $parents = []): void
{
    app(AppSettingsService::class)->updateAppFeatures(User::factory()->parent()->create(), [AppFeature::LifecycleEmails->value => $mode], $parents);
    Cache::flush();
}

/**
 * @param  array<string, mixed>  $pet
 * @return array{0: User, 1: User, 2: Pet}
 */
function leFamily(array $pet = [], string $locale = 'sl'): array
{
    $parent = User::factory()->parent()->create(['timezone' => 'Europe/Ljubljana', 'email' => 'starš'.random_int(1, 999999).'@posta.si']);
    $child = User::factory()->pinOnlyChild()->create(['parent_id' => $parent->id, 'name' => 'Skrivnostnež']);
    app(FamilyService::class)->ensureFamilyFor($child);
    $row = Pet::factory()->create(['user_id' => $child->id, 'name' => 'Luna']);
    $row->forceFill(['family_id' => $parent->fresh()->family->id, 'born_at' => now()->subDays(3), ...$pet])->saveQuietly();
    PetStatusPeriod::where('pet_id', $row->id)->delete();
    DevicePushToken::create(['user_id' => $parent->id, 'expo_push_token' => 'ExponentPushToken['.Str::random(12).']', 'platform' => 'ios', 'locale' => $locale, 'last_seen_at' => now()]);

    return [$parent->fresh(), $child, $row->fresh()];
}

/** @return array{0: User, 1: User, 2: Pet} */
function leTrial(string $endsUtc): array
{
    $end = Carbon::parse($endsUtc, 'UTC');
    $family = leFamily(['challenge_paid_at' => null, 'challenge_paid_source' => null, 'trial_granted' => true, 'born_at' => $end->copy()->subDays(7), 'trial_ends_at' => $end]);
    leCare($family[1], $family[2]);

    return $family;
}

function leCare(User $child, Pet $pet, ?Carbon $at = null): void
{
    (new ActivityLog)->forceFill(['pet_id' => $pet->id, 'actor_user_id' => $child->id, 'activity_type' => ActivityType::FedPet->value, 'value' => 1, 'created_at' => $at ?? now()])->save();
}

/** @return array<string, int> */
function leRun(): array
{
    return array_filter(app(LifecycleEmailService::class)->processDue());
}

/** @param array<string, mixed> $row */
function leCertificate(User $child, Pet $pet, array $row = []): void
{
    ChallengeCertificate::create([
        'family_id' => $pet->family_id, 'pet_id' => $pet->id, 'child_user_id' => $child->id, 'chapter' => 1, 'number' => 'PP-2027-'.random_int(100000, 999999),
        'outcome' => CertificateOutcome::Certificate, 'reason' => null, 'care_score' => 88, 'started_at' => now()->subDays(84), 'completed_at' => now(),
        'completed_local_date' => '2027-01-20', 'species' => $pet->speciesValue(), 'breed_type' => $pet->breed_type, 'default_pet_name' => 'Luna', 'notified_at' => now(), ...$row,
    ]);
}

it('sends nothing while the switch is off, and only to test families in test mode', function () {
    leSwitch(FeatureMode::Off);
    [$parent] = leTrial('2027-01-21 08:00:00');
    leTrial('2027-01-21 08:00:00');
    expect(leRun())->toBe([]);

    leSwitch(FeatureMode::TestFamilies, [$parent->id]);
    expect(leRun())->toBe(['trial_ending' => 1])
        ->and(OutboundEmail::sole()->user_id)->toBe($parent->id);
});

it('writes to the parent once in the last 24 h of the trial, in their language, without the child\'s name', function () {
    [$parent, $child, $pet] = leTrial('2027-01-21 08:30:00');
    leCare($child, $pet, now()->subDays(2));
    leAt('2027-01-20 08:00:00');
    expect(leRun())->toBe([]);

    leAt('2027-01-20 09:00:00');
    expect(leRun())->toBe(['trial_ending' => 1])->and(leRun())->toBe([]);
    $mail = OutboundEmail::sole();
    expect($mail->to_address)->toBe($parent->email)
        ->and($mail->locale)->toBe('sl')
        ->and($mail->subject)->toBe('Luna: brezplačni teden se izteka')
        ->and($mail->text)->toContain('Konec preizkusa: 21. januarja 2027, 9:30')
        ->and($mail->text)->toContain('Dnevi, ko je otrok skrbel za ljubljenčka: 2 / 7')
        ->and($mail->text.$mail->html)->not->toContain('Skrivnostnež')->not->toContain('€');
});

it('writes only between 8:00 and 20:00 on the family\'s clock', function () {
    leTrial('2027-01-21 05:00:00');
    leAt('2027-01-20 19:30:00'); // 20:30
    expect(leRun())->toBe([]);
    leAt('2027-01-21 04:00:00'); // 5:00
    expect(leRun())->toBe([]);
    leAt('2027-01-21 07:05:00'); // 8:05 — the trial ended at 6:00
    expect(leRun())->toBe(['trial_ended' => 1]);
});

it('tells the parent that the trial ended, but not days later and not after a purchase', function () {
    [, , $pet] = leTrial('2027-01-20 08:00:00');
    [, , $paid] = leTrial('2027-01-20 08:00:00');
    $paid->forceFill(['challenge_paid_at' => now(), 'challenge_paid_source' => 'purchase'])->saveQuietly();
    leTrial('2027-01-18 08:00:00');
    expect(leRun())->toBe(['trial_ended' => 1])
        ->and(LifecycleEmail::sole()->pet_id)->toBe($pet->id);
});

it('writes when no child cared for the pet for 24 h, once per silence and at most weekly', function () {
    [, $child, $pet] = leFamily();
    leCare($child, $pet, now()->subHours(23));
    expect(leRun())->toBe([]);

    leAt('2027-01-20 11:00:00');
    expect(leRun())->toBe(['child_inactive' => 1])->and(leRun())->toBe([]);

    leCare($child, $pet);
    leAt('2027-01-22 09:00:00');
    expect(leRun())->toBe([]); // a second silence in the same week
    leCare($child, $pet, Carbon::parse('2027-01-28 09:00:00', 'UTC'));
    leAt('2027-01-29 10:00:00');
    expect(leRun())->toBe(['child_inactive' => 1]);
});

it('does not warn about the shelter once the challenge is over (M6-C09)', function () {
    [, $child, $pet] = leFamily();
    DB::table('pets')->where('id', $pet->id)->update(['born_at' => now()->subDays(90)]);
    DB::table('pet_caretakers')->where('pet_id', $pet->id)->update(['started_at' => now()->subDays(90)]);
    leCare($child, $pet->fresh(), now()->subHours(30));
    expect(leRun()['child_inactive'] ?? 0)->toBe(0);
});

it('does not count pauses as silence and skips paused, sick, finished and long-abandoned pets', function () {
    [, $child, $pet] = leFamily();
    leCare($child, $pet, now()->subHours(40));
    // Two overlapping pauses cover 20 of the 40 h.
    PetStatusPeriod::create(['pet_id' => $pet->id, 'kind' => PetStatusPeriodKind::HardStop, 'started_at' => now()->subHours(30), 'ended_at' => now()->subHours(12)]);
    PetStatusPeriod::create(['pet_id' => $pet->id, 'kind' => PetStatusPeriodKind::Illness, 'started_at' => now()->subHours(22), 'ended_at' => now()->subHours(10)]);
    expect(leRun())->toBe([]);
    leAt('2027-01-20 13:00:00'); // 24 h of game time
    expect(leRun())->toBe(['child_inactive' => 1]);

    leFamily(['is_hard_stopped' => true]);
    leFamily(['illness_until' => now()->addHours(5)]);
    leFamily(['is_game_over' => true]);
    leFamily(['born_at' => now()->subDays(20)]);
    [, $kid, $done] = leFamily();
    leCertificate($kid, $done, ['notified_at' => now()->subDays(10)]);
    expect(leRun())->toBe([]);
});

it('tells the parent how the challenge ended, one e-mail for siblings who finish together', function (?CertificateReason $reason, string $subject) {
    [$parent, $child, $pet] = leFamily();
    $sibling = User::factory()->pinOnlyChild()->create(['parent_id' => $parent->id]);
    $row = $reason === null ? [] : ['outcome' => CertificateOutcome::Report, 'reason' => $reason, 'number' => null];
    leCertificate($child, $pet, $row);
    leCertificate($sibling, $pet, $row);
    expect(leRun())->toBe(['challenge_finished' => 1])
        ->and(OutboundEmail::sole()->subject)->toBe('Luna: '.$subject);
})->with([
    'certificate' => [null, 'izziv je zaključen, certifikat je pripravljen'],
    'low score' => [CertificateReason::LowScore, 'izziv je zaključen, poročilo je pripravljeno'],
    'milestone' => [CertificateReason::Milestone, 'izziv je zaključen, poročilo je pripravljeno'],
    'game over' => [CertificateReason::GameOver, 'ljubljenček je odšel v virtualno zavetišče'],
]);

it('writes to both parents in their own language, never to an unverified, made-up or switched-off address', function () {
    [$parent, , $pet] = leTrial('2027-01-21 08:00:00');
    foreach ([['email' => 'b@posta.si'], ['email' => 'c@posta.si', 'email_verified_at' => null], ['email' => 'd@petprep.test'], ['email' => 'e@posta.si', 'lifecycle_emails_off_at' => now()]] as $row) {
        $other = User::factory()->parent()->create();
        $other->forceFill($row)->save();
        DB::table('family_user')->where('user_id', $other->id)->update(['family_id' => $pet->family_id]);
    }
    expect(leRun())->toBe(['trial_ending' => 2])
        ->and(OutboundEmail::orderBy('to_address')->pluck('locale', 'to_address')->all())->toBe(['b@posta.si' => 'en', $parent->email => 'sl']);
});

it('sends the e-mail from PetPrep with a one-click unsubscribe header', function () {
    [$parent] = leTrial('2027-01-21 08:00:00');
    leRun();
    expect(app(OutboundEmailSender::class)->run())->toBe(['sent' => 1, 'retry' => 0, 'failed' => 0]);
    $message = app('mailer')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
    expect($message->getFrom()[0]->getName())->toBe('PetPrep')
        ->and($message->getHeaders()->get('List-Unsubscribe')->getBodyAsString())->toContain('https://api.petprep.si/emails/reminders/'.$parent->id.'/sl')
        ->and($message->getHeaders()->get('List-Unsubscribe-Post')->getBodyAsString())->toBe('List-Unsubscribe=One-Click');
});

it('does not send an e-mail that is no longer true or wanted', function (string $change) {
    [$parent, , $pet] = leTrial('2027-01-21 08:00:00');
    leRun();
    match ($change) {
        'paid' => $pet->forceFill(['challenge_paid_at' => now(), 'challenge_paid_source' => 'purchase'])->saveQuietly(),
        'trial over' => leAt('2027-01-21 08:01:00'),
        'switched off' => $parent->forceFill(['lifecycle_emails_off_at' => now()])->save(),
        'new address' => $parent->forceFill(['email' => 'nov@posta.si'])->save(),
    };
    app(OutboundEmailSender::class)->run();
    expect(OutboundEmail::sole()->status)->toBe(OutboundEmail::STATUS_CANCELLED);
})->with(['paid', 'trial over', 'switched off', 'new address']);

function leSecondParent(Pet $pet): User
{
    $other = User::factory()->parent()->create(['email' => 'drugi'.random_int(1, 999999).'@posta.si']);
    DB::table('family_user')->where('user_id', $other->id)->update(['family_id' => $pet->family_id]);

    return $other->fresh();
}

it('cancels a queued e-mail of a parent who left the family, and sends the other parent\'s', function () {
    [$parent, , $pet] = leTrial('2027-01-21 08:00:00');
    $other = leSecondParent($pet);
    expect(leRun())->toBe(['trial_ending' => 2]);
    DB::table('family_user')->where('user_id', $other->id)->delete();
    app(OutboundEmailSender::class)->run();
    expect(OutboundEmail::where('user_id', $other->id)->sole()->status)->toBe(OutboundEmail::STATUS_CANCELLED)
        ->and(OutboundEmail::where('user_id', $parent->id)->sole()->status)->toBe(OutboundEmail::STATUS_SENT);
});

it('cancels queued e-mails when the switch goes off', function () {
    leTrial('2027-01-21 08:00:00');
    leRun();
    leSwitch(FeatureMode::Off);
    app(OutboundEmailSender::class)->run();
    expect(OutboundEmail::sole()->status)->toBe(OutboundEmail::STATUS_CANCELLED);
});

it('keeps a late retry until 8:00 on the family\'s clock', function (string $nowUtc) {
    leTrial('2027-01-21 08:00:00');
    leAt('2027-01-20 18:54:00');
    leRun();
    leAt($nowUtc);
    app(OutboundEmailSender::class)->run();
    $email = OutboundEmail::sole();
    expect($email->status)->toBe(OutboundEmail::STATUS_PENDING)
        ->and($email->attempts)->toBe(0)
        ->and($email->next_attempt_at->toIso8601ZuluString())->toBe('2027-01-21T07:00:00Z');

    leAt('2027-01-21 07:00:00');
    app(OutboundEmailSender::class)->run();
    expect($email->fresh()->status)->toBe(OutboundEmail::STATUS_SENT);
})->with(['evening' => '2027-01-20 19:30:00', 'night' => '2027-01-21 01:00:00']);

it('still writes to the second parent when queuing failed for them the first time', function () {
    [, $child, $pet] = leFamily();
    leCare($child, $pet, now()->subHours(25));
    leSecondParent($pet);
    $n = 0;
    OutboundEmail::creating(function () use (&$n): void {
        if (++$n === 2) {
            throw new RuntimeException('x');
        }
    });
    leRun();
    expect(OutboundEmail::count())->toBe(1);
    leRun();
    leRun();
    expect(OutboundEmail::count())->toBe(2);
});

it('switches the reminders off and on only through the signed link, and opening it changes nothing', function () {
    [$parent] = leFamily();
    $url = LifecycleEmailComposer::optOutUrl($parent->id, 'sl');
    get($url)->assertOk()->assertSee('Izklopi opomnike')->assertDontSee($parent->email);
    expect($parent->fresh()->lifecycle_emails_off_at)->toBeNull();

    post($url, ['List-Unsubscribe' => 'One-Click'])->assertOk()->assertSee('Opomniki so izklopljeni');
    expect($parent->fresh()->lifecycle_emails_off_at)->not->toBeNull();
    post($url, ['reminders' => 'on'])->assertOk();
    expect($parent->fresh()->lifecycle_emails_off_at)->toBeNull();

    post(str_replace("/{$parent->id}/", '/'.($parent->id + 1).'/', $url))->assertForbidden();
    post("https://api.petprep.si/emails/reminders/{$parent->id}/sl")->assertForbidden();
});

it('deletes finished queue rows after 90 days and still never repeats the e-mail', function () {
    leTrial('2027-01-21 08:00:00');
    leRun();
    app(OutboundEmailSender::class)->run();
    OutboundEmail::query()->update(['created_at' => now()->subDays(91)]);
    expect(leRun())->toBe([])->and(OutboundEmail::count())->toBe(0)->and(LifecycleEmail::count())->toBe(1);
});

it('has every text in all 15 languages', function () {
    [$parent, , $pet] = leFamily();
    $keys = array_keys(Arr::dot(require lang_path('en/lifecycle_mail.php')));
    foreach (AuthEmailComposer::LOCALES as $locale) {
        expect(array_keys(Arr::dot(require lang_path($locale.'/lifecycle_mail.php'))))->toBe($keys, $locale);
        foreach (LifecycleEmailKind::cases() as $kind) {
            $mail = app(LifecycleEmailComposer::class)->compose($parent, $pet, $kind, $locale, ['ends_at' => now(), 'days' => [5, 7]]);
            expect($mail['text'].$mail['subject'])->not->toContain('lifecycle_mail.')->not->toContain('auth_mail.');
        }
    }
    $pet->name = '';
    expect(app(LifecycleEmailComposer::class)->compose($parent, $pet, LifecycleEmailKind::TrialEnded, 'cs')['subject'])->toBe('Bezplatný týden skončil');
});
