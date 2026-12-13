<?php

use App\Jobs\DeleteKlaviyoProfile;
use App\Jobs\SyncEmailContactsToKlaviyo;
use App\Models\EmailContact;
use App\Models\EmailSignup;
use App\Services\Klaviyo\EmailContactKlaviyoSync;
use App\Services\Klaviyo\KlaviyoClient;
use App\Services\Klaviyo\KlaviyoException;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

/*
|--------------------------------------------------------------------------
| M6-S10 — website e-mail contacts → Klaviyo (hourly job)
|--------------------------------------------------------------------------
| Unsubscribes pulled first (paginated, 2 h overlap); only contacts with a WEBSITE consent are sent
| (the app's »Obvestite me« never); new contacts subscribed once, as a normal subscription (list's
| double opt-in applies), and only when Klaviyo has no marketing history for them; only the privacy
| policy fields leave; a refused 4xx batch is skipped, 429 / 5xx retried; deleting any contact asks
| Klaviyo to delete the profile.
*/

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-12-13 10:00:00', 'UTC'));
    config(['services.klaviyo.private_key' => 'pk_test_secret', 'services.klaviyo.list_id' => 'LIST1']);
    Cache::forget(EmailContactKlaviyoSync::CURSOR_KEY);
});

/** @param  list<array<string, mixed>>  $suppressed  @param  list<array<string, mixed>>  $known */
function klaviyoFake(array $suppressed = [], array $known = []): void
{
    Http::fake(function (Request $r) use ($suppressed, $known) {
        $url = urldecode($r->url());

        return match (true) {
            str_contains($url, '/api/profiles') && str_contains($url, 'any(email') => Http::response(['data' => $known, 'links' => ['next' => null]]),
            str_contains($url, '/api/profiles') => Http::response(['data' => $suppressed, 'links' => ['next' => null]]),
            str_contains($url, 'profile-bulk-import-jobs') => Http::response(['data' => ['id' => 'job']], 202),
            default => Http::response(null, 202),
        };
    });
}

function contactWithSignup(string $email, array $contact = [], array $signup = []): EmailContact
{
    $c = EmailContact::factory()->create(['email' => $email, 'last_seen_at' => now()->subMinute(), ...$contact]);
    EmailSignup::factory()->create([
        'email_contact_id' => $c->id, 'purpose' => 'early_access', 'source' => 'early_access', 'page_path' => '/sl/zgodnji-dostop',
        'locale' => 'sl', 'species' => 'dog', 'breed' => 'border_collie', 'utm_source' => 'facebook', 'referrer_host' => 'facebook.com',
        'consent_version' => 'ea-2026-11', 'created_at' => now()->subMinute(), ...$signup,
    ]);

    return $c;
}

function sentTo(string $part): array
{
    return Http::recorded(fn (Request $r) => str_contains(urldecode($r->url()), $part))->map(fn ($pair) => $pair[0])->values()->all();
}

test('nothing is sent while the key or the list id is missing', function () {
    config(['services.klaviyo.list_id' => null]);
    Http::fake();
    contactWithSignup('a@example.com');

    expect(app(EmailContactKlaviyoSync::class)->run())->toBeNull();
    Http::assertNothingSent();
    expect(EmailContact::first()->provider_synced_at)->toBeNull();
});

test('a new website contact is imported with only the policy fields and subscribed once (normal subscription)', function () {
    klaviyoFake();
    contactWithSignup('new@example.com');

    expect(app(EmailContactKlaviyoSync::class)->run())->toBe(['unsubscribed' => 0, 'updated' => 0, 'subscribed' => 1, 'skipped' => 0]);

    $import = sentTo('profile-bulk-import-jobs')[0];
    $p = $import['data']['attributes']['profiles']['data'][0]['attributes'];
    expect($import->hasHeader('Authorization', 'Klaviyo-API-Key pk_test_secret'))->toBeTrue()
        ->and($import->hasHeader('revision', '2026-07-15'))->toBeTrue()
        ->and($p['email'])->toBe('new@example.com')
        ->and($p)->not->toHaveKey('locale')
        ->and(array_keys($p['properties']))->toEqualCanonicalizing(['petprep_language', 'petprep_signup_page', 'petprep_breed', 'petprep_purposes', 'petprep_signups', 'petprep_first_seen', 'petprep_last_seen'])
        ->and($p['properties']['petprep_breed'])->toBe('border_collie')
        ->and(json_encode($import->data()))->not->toContain('facebook')->not->toContain('"dog"');

    $sub = sentTo('profile-subscription-bulk-create-jobs')[0];
    expect($sub['data']['attributes'])->not->toHaveKey('historical_import')
        ->and($sub['data']['relationships']['list']['data']['id'])->toBe('LIST1')
        ->and($sub['data']['attributes']['profiles']['data'][0]['attributes']['subscriptions']['email']['marketing'])->toBe(['consent' => 'SUBSCRIBED']);
    expect(EmailContact::first()->provider_synced_at->equalTo(now()->subSecond()))->toBeTrue();

    // Second run: nothing new → no push at all.
    klaviyoFake();
    app(EmailContactKlaviyoSync::class)->run();
    expect(sentTo('bulk'))->toBeEmpty();
});

test('a new contact Klaviyo already knows (website early access, unsubscribed) is not subscribed again', function () {
    klaviyoFake(known: [
        ['type' => 'profile', 'id' => 'P1', 'attributes' => ['email' => 'Web@Example.com', 'subscriptions' => ['email' => ['marketing' => ['consent' => 'SUBSCRIBED']]]]],
        ['type' => 'profile', 'id' => 'P2', 'attributes' => ['email' => 'left@example.com', 'subscriptions' => ['email' => ['marketing' => ['consent' => 'UNSUBSCRIBED', 'suppression' => [['reason' => 'UNSUBSCRIBE', 'timestamp' => '2026-12-12T09:00:00']]]]]]],
        ['type' => 'profile', 'id' => 'P3', 'attributes' => ['email' => 'fresh@example.com', 'subscriptions' => ['email' => ['marketing' => ['consent' => 'NEVER_SUBSCRIBED']]]]],
    ]);
    contactWithSignup('web@example.com');
    contactWithSignup('left@example.com');
    contactWithSignup('fresh@example.com');

    expect(app(EmailContactKlaviyoSync::class)->run())->toMatchArray(['updated' => 2, 'subscribed' => 1]);
    $emails = collect(sentTo('profile-subscription-bulk-create-jobs')[0]['data']['attributes']['profiles']['data'])->pluck('attributes.email')->all();
    expect($emails)->toBe(['fresh@example.com']);
});

test('the app\'s »Obvestite me« contact is never sent; app-only signups add nothing to a website contact', function () {
    klaviyoFake();
    contactWithSignup('app@example.com', [], ['source' => 'app_phase2', 'consent_version' => 'app-p2-2026-11', 'breed' => null]);
    $both = contactWithSignup('both@example.com', [], ['breed' => 'beagle']);
    EmailSignup::factory()->create(['email_contact_id' => $both->id, 'purpose' => 'early_access', 'source' => 'app_phase2', 'consent_version' => 'app-p2-2026-11', 'page_path' => '/app', 'breed' => 'poodle', 'locale' => 'en', 'created_at' => now()->subSeconds(30)]);

    app(EmailContactKlaviyoSync::class)->run();
    $profiles = sentTo('profile-bulk-import-jobs')[0]['data']['attributes']['profiles']['data'];
    expect(collect($profiles)->pluck('attributes.email')->all())->toBe(['both@example.com'])
        ->and($profiles[0]['attributes']['properties']['petprep_breed'])->toBe('beagle')
        ->and($profiles[0]['attributes']['properties']['petprep_signups'])->toBe(1);
    expect(EmailContact::where('email', 'app@example.com')->first()->provider_synced_at)->toBeNull();
});

test('newsletter-only contacts stay on the server until the news start (privacy policy)', function () {
    klaviyoFake();
    contactWithSignup('news@example.com', [], ['purpose' => 'newsletter', 'source' => 'breed_quiz', 'consent_version' => '2026-11']);

    expect(app(EmailContactKlaviyoSync::class)->run())->toMatchArray(['updated' => 0, 'subscribed' => 0]);
    expect(sentTo('bulk'))->toBeEmpty();
});

test('a changed contact is only re-imported, never subscribed again; one seen during the run waits', function () {
    klaviyoFake();
    contactWithSignup('old@example.com', ['provider_synced_at' => now()->subDay(), 'last_seen_at' => now()->subHour()]);
    contactWithSignup('late@example.com', ['last_seen_at' => now()]);

    expect(app(EmailContactKlaviyoSync::class)->run())->toMatchArray(['updated' => 1, 'subscribed' => 0]);
    expect(sentTo('profile-subscription-bulk-create-jobs'))->toBeEmpty()
        ->and(sentTo('any(email'))->toBeEmpty();
    expect(EmailContact::where('email', 'late@example.com')->first()->provider_synced_at)->toBeNull();
});

test('unsubscribes (global or from our list) are pulled first with a 2 h overlap and the contact is never pushed', function () {
    klaviyoFake(suppressed: [
        ['type' => 'profile', 'id' => 'P1', 'attributes' => ['email' => 'Gone@Example.com', 'subscriptions' => ['email' => ['marketing' => [
            'suppression' => [['reason' => 'UNSUBSCRIBE', 'timestamp' => '2026-12-12T09:00:00']], 'list_suppressions' => [],
        ]]]]],
        ['type' => 'profile', 'id' => 'P2', 'attributes' => ['email' => 'listgone@example.com', 'subscriptions' => ['email' => ['marketing' => [
            'suppression' => [], 'list_suppressions' => [['list_id' => 'OTHER', 'reason' => 'USER_SUPPRESSED', 'timestamp' => '2026-12-11T08:00:00'], ['list_id' => 'LIST1', 'reason' => 'USER_SUPPRESSED', 'timestamp' => '2026-12-12T08:00:00']],
        ]]]]],
    ]);
    contactWithSignup('gone@example.com', ['provider_synced_at' => now()->subDays(3), 'last_seen_at' => now()->subHour()]);
    contactWithSignup('listgone@example.com', ['provider_synced_at' => now()->subDays(3), 'last_seen_at' => now()->subHour()]);

    expect(app(EmailContactKlaviyoSync::class)->run())->toMatchArray(['unsubscribed' => 2, 'updated' => 0]);
    expect(EmailContact::where('email', 'gone@example.com')->first()->unsubscribed_at->toIso8601String())->toBe('2026-12-12T09:00:00+00:00')
        ->and(EmailContact::where('email', 'listgone@example.com')->first()->unsubscribed_at->toIso8601String())->toBe('2026-12-12T08:00:00+00:00');
    expect(sentTo('bulk'))->toBeEmpty()
        ->and(sentTo('greater-than(subscriptions.email.marketing.suppression.timestamp,2026-11-13T08:00:00Z)'))->toHaveCount(1)
        ->and(sentTo('equals(subscriptions.email.marketing.list_suppressions.list_id,"LIST1")'))->toHaveCount(1);
    expect(Cache::get(EmailContactKlaviyoSync::CURSOR_KEY))->toBe('2026-12-13T10:00:00+00:00');
});

test('the unsubscribe pull follows the next link as is, keeping filter and cursor', function () {
    $next = 'https://a.klaviyo.com/api/profiles?filter=greater-than%28x%29&page%5Bcursor%5D=abc';
    Http::fake(function (Request $r) use ($next) {
        $url = $r->url();
        if (str_contains($url, 'cursor')) {
            return Http::response(['data' => [['type' => 'profile', 'attributes' => ['email' => 'p2@example.com', 'subscriptions' => ['email' => ['marketing' => ['suppression' => [['reason' => 'UNSUBSCRIBE', 'timestamp' => '2026-12-12T09:00:00']]]]]]]], 'links' => ['next' => null]]);
        }

        return Http::response(['data' => [], 'links' => ['next' => str_contains(urldecode($url), 'list_suppressions') ? null : $next]]);
    });

    $out = app(KlaviyoClient::class)->suppressedSince(now()->subDay());
    expect(array_keys($out))->toBe(['p2@example.com']);
    expect(Http::recorded(fn (Request $r) => $r->url() === $next))->toHaveCount(1);
});

test('a foreign next link is never followed with our key', function () {
    Http::fake(['*' => Http::response(['data' => [], 'links' => ['next' => 'https://evil.example/api/profiles?page=2']])]);

    expect(fn () => app(KlaviyoClient::class)->suppressedSince(now()->subDay()))->toThrow(KlaviyoException::class);
    Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'evil.example'));
});

test('a 400 batch is skipped and logged without e-mails; a 429 stops the run for a retry; errors never carry the body', function () {
    $status = 400;
    Http::fake(function (Request $r) use (&$status) {
        $url = urldecode($r->url());
        if (str_contains($url, '/api/profiles')) {
            return Http::response(['data' => [], 'links' => ['next' => null]]);
        }
        if (str_contains($url, 'profile-bulk-import-jobs')) {
            return Http::response(['errors' => [['code' => $status === 400 ? 'invalid' : 'throttled', 'detail' => 'bad@example.com is refused']]], $status);
        }

        return Http::response(null, 202);
    });
    contactWithSignup('bad@example.com');

    expect(app(EmailContactKlaviyoSync::class)->run())->toMatchArray(['skipped' => 1, 'subscribed' => 0]);
    expect(EmailContact::first()->provider_synced_at)->toBeNull();

    $status = 429;
    try {
        (new SyncEmailContactsToKlaviyo)->handle(app(EmailContactKlaviyoSync::class));
        $this->fail('expected KlaviyoException');
    } catch (KlaviyoException $e) {
        expect($e->getMessage())->not->toContain('@')->toContain('429')->toContain('throttled');
    }
    expect(EmailContact::first()->provider_synced_at)->toBeNull();
});

test('deleting any contact asks Klaviyo to delete the profile 10 min later; without a key the job fails visibly', function () {
    Queue::fake();
    $sent = contactWithSignup('sent@example.com', ['provider_synced_at' => now()->subDay()]);
    $unsent = contactWithSignup('unsent@example.com');

    $sent->delete();
    $unsent->delete();

    Queue::assertPushed(DeleteKlaviyoProfile::class, 2);
    Queue::assertPushed(DeleteKlaviyoProfile::class, fn (DeleteKlaviyoProfile $j) => $j->email === 'unsent@example.com' && $j->delay->equalTo(now()->addMinutes(10)));

    klaviyoFake();
    (new DeleteKlaviyoProfile('sent@example.com'))->handle(app(KlaviyoClient::class));
    expect(sentTo('data-privacy-deletion-jobs')[0]['data']['attributes']['profile']['data']['attributes']['email'])->toBe('sent@example.com');

    config(['services.klaviyo.private_key' => null]);
    $job = Mockery::mock(DeleteKlaviyoProfile::class, ['x@example.com'])->makePartial();
    $job->shouldReceive('fail')->once();
    $job->handle(app(KlaviyoClient::class));
});

test('the command queues the job and is scheduled hourly at :37', function () {
    Queue::fake();
    $this->artisan('klaviyo:sync-contacts')->assertSuccessful();
    Queue::assertPushed(SyncEmailContactsToKlaviyo::class);

    $event = collect(app(Schedule::class)->events())->first(fn ($e) => str_contains((string) $e->command, 'klaviyo:sync-contacts'));
    expect($event)->not->toBeNull()->and($event->expression)->toBe('37 * * * *');
    expect((new SyncEmailContactsToKlaviyo)->timeout)->toBeLessThan((int) config('queue.connections.redis.retry_after'));
});
