<?php

use App\Enums\Phase2PriceChoice;
use App\Filament\Resources\UserResource\Pages\EditUser;
use App\Jobs\DeleteKlaviyoProfile;
use App\Jobs\SyncEmailContactsToKlaviyo;
use App\Models\DevicePushToken;
use App\Models\EmailContact;
use App\Models\EmailSignup;
use App\Models\KlaviyoObject;
use App\Models\KlaviyoProfile;
use App\Models\RealPetSubscription;
use App\Models\User;
use App\Services\AccountDeletionService;
use App\Services\EmailSignupService;
use App\Services\Klaviyo\EmailContactKlaviyoSync;
use App\Services\Klaviyo\KlaviyoCatalog;
use App\Services\Klaviyo\KlaviyoClient;
use App\Services\Klaviyo\KlaviyoException;
use App\Services\NewsConsentService;
use App\Services\Validation\Phase2InterestService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;

/*
|--------------------------------------------------------------------------
| M6-S10 + M6-S19 — all our e-mails → Klaviyo (hourly job)
|--------------------------------------------------------------------------
| Only people who agreed to news (website sign-up, or the box / switch in the app) go there, once per
| list, as a historical import (no e-mail from Klaviyo) and never after an unsubscribe. Lists and
| segments are made by the sync. Children, names and internal families never leave. A deleted
| account or contact is deleted in Klaviyo too.
*/

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-12-24 10:00:00', 'UTC'));
    Sleep::fake();
    config(['services.klaviyo.private_key' => 'pk_test_secret', 'services.klaviyo.list_id' => null]);
    Cache::forget(EmailContactKlaviyoSync::CURSOR_KEY);
});

/** @param  list<array<string, mixed>>  $suppressed  @param  list<array<string, mixed>>  $known */
function klaviyoFake(array $suppressed = [], array $known = [], ?callable $first = null): void
{
    Http::swap(new HttpFactory);
    Http::fake(function (Request $r) use ($suppressed, $known, $first) {
        $url = urldecode($r->url());
        $answer = $first ? $first($r, $url) : null;
        $name = $r->method() === 'POST' ? data_get($r->data(), 'data.attributes.name') : null;

        return $answer ?? match (true) {
            str_contains($url, '/api/lists') && $r->method() === 'POST' => Http::response(['data' => ['id' => $name === 'PetPrep · Novice' ? 'NEWS' : 'EARLY']], 201),
            str_contains($url, '/api/lists') && str_contains($url, 'equals(name') => Http::response(['data' => []]),
            str_contains($url, '/api/lists') => Http::response(['data' => [['type' => 'list', 'id' => 'SITE'], ['type' => 'list', 'id' => 'EARLY'], ['type' => 'list', 'id' => 'NEWS']], 'links' => ['next' => null]]),
            str_contains($url, '/api/segments') && $r->method() === 'POST' => Http::response(['data' => ['id' => 'S'.substr(md5((string) $name), 0, 6)]], 201),
            str_contains($url, '/api/segments') => Http::response(['data' => []]),
            str_contains($url, '/api/profiles') && str_contains($url, 'any(email') => Http::response(['data' => $known, 'links' => ['next' => null]]),
            str_contains($url, '/api/profiles') => Http::response(['data' => $suppressed, 'links' => ['next' => null]]),
            default => Http::response(null, 202),
        };
    });
}

function contactWithSignup(string $email, array $contact = [], array $signup = []): EmailContact
{
    $c = EmailContact::factory()->create(['email' => $email, 'last_seen_at' => now()->subMinute(), ...$contact]);
    EmailSignup::factory()->create([
        'email_contact_id' => $c->id, 'purpose' => 'early_access', 'source' => 'early_access_form', 'page_path' => '/sl/zgodnji-dostop',
        'locale' => 'sl', 'species' => 'dog', 'breed' => 'border_collie', 'utm_source' => 'facebook', 'referrer_host' => 'facebook.com',
        'consent_version' => 'ea-2026-11', 'created_at' => Carbon::parse('2026-12-01 08:00:00', 'UTC'), ...$signup,
    ]);

    return $c;
}

function sentTo(string $part, string $method = 'POST'): array
{
    return Http::recorded(fn (Request $r) => $r->method() === $method && str_contains(urldecode($r->url()), $part))->map(fn ($pair) => $pair[0])->values()->all();
}

/** @return array<string, array<string, mixed>> e-mail => properties of everything imported */
function importedProfiles(): array
{
    return collect(sentTo('profile-bulk-import-jobs'))->flatMap(fn (Request $r) => $r['data']['attributes']['profiles']['data'])
        ->mapWithKeys(fn (array $p) => [$p['attributes']['email'] => $p['attributes']['properties']])->all();
}

/** @return array<string, list<string>> list id => subscribed e-mails */
function subscribedOn(): array
{
    return collect(sentTo('profile-subscription-bulk-create-jobs'))->mapWithKeys(fn (Request $r) => [
        $r['data']['relationships']['list']['data']['id'] => collect($r['data']['attributes']['profiles']['data'])->pluck('attributes.email')->all(),
    ])->all();
}

/** An app parent who agreed to news in the app. */
function newsParent(string $email, array $more = []): User
{
    return tap(User::factory()->create(['role' => 'parent', 'email' => $email, ...$more]), fn (User $u) => app(NewsConsentService::class)->set($u, true));
}

function syncKlaviyo(): ?array
{
    return app(EmailContactKlaviyoSync::class)->run();
}

function klaviyoProfile(string $email, array $marketing): array
{
    return ['type' => 'profile', 'id' => 'P', 'attributes' => ['email' => $email, 'subscriptions' => ['email' => ['marketing' => $marketing]]]];
}

test('nothing is sent while the key is missing', function () {
    config(['services.klaviyo.private_key' => null]);
    Http::fake();
    contactWithSignup('a@example.com');

    expect(syncKlaviyo())->toBeNull();
    Http::assertNothingSent();
    expect(KlaviyoProfile::count())->toBe(0);
});

test('a website contact becomes a profile and is subscribed silently, with the date it consented', function () {
    klaviyoFake();
    contactWithSignup('new@example.com');

    expect(syncKlaviyo())->toMatchArray(['deleted' => 0, 'unsubscribed' => 0, 'updated' => 0, 'subscribed' => 1, 'skipped' => 0]);

    $import = sentTo('profile-bulk-import-jobs')[0];
    $p = importedProfiles()['new@example.com'];
    expect($import->hasHeader('Authorization', 'Klaviyo-API-Key pk_test_secret'))->toBeTrue()
        ->and($p)->toMatchArray(['petprep_language' => 'sl', 'petprep_breed' => 'border_collie', 'petprep_species' => ['dog'], 'petprep_sources' => ['early_access_form'], 'petprep_app_parent' => false, 'petprep_app_registered_at' => null, 'petprep_stage' => 'website'])
        ->and(json_encode($import->data()))->not->toContain('facebook');

    $sub = sentTo('profile-subscription-bulk-create-jobs')[0]['data'];
    expect($sub['attributes']['historical_import'])->toBeTrue()
        ->and($sub['attributes']['profiles']['data'][0]['attributes']['subscriptions']['email']['marketing'])->toBe(['consent' => 'SUBSCRIBED', 'consented_at' => '2026-12-01T08:00:00Z'])
        ->and(subscribedOn())->toBe(['EARLY' => ['new@example.com']]);
    expect(EmailContact::first()->provider_synced_at)->not->toBeNull();

    // Second run: nothing changed → no push at all.
    klaviyoFake();
    expect(syncKlaviyo())->toMatchArray(['updated' => 0, 'subscribed' => 0]);
    expect(sentTo('bulk'))->toBeEmpty();
});

test('each purpose has its own list; a later consent only adds the new list', function () {
    klaviyoFake();
    $c = contactWithSignup('both@example.com');
    contactWithSignup('news@example.com', [], ['purpose' => 'newsletter', 'source' => 'breed_quiz', 'consent_version' => '2026-11']);
    syncKlaviyo();
    expect(subscribedOn())->toBe(['EARLY' => ['both@example.com'], 'NEWS' => ['news@example.com']]);

    EmailSignup::factory()->create(['email_contact_id' => $c->id, 'purpose' => 'newsletter', 'source' => 'real_cost', 'consent_version' => '2026-11', 'created_at' => now()->subMinute()]);
    klaviyoFake();
    syncKlaviyo();
    expect(subscribedOn())->toBe(['NEWS' => ['both@example.com']]);
});

test('an app parent goes only with a consent; no child, name or internal family leaves', function () {
    klaviyoFake();
    $parent = newsParent('Mama@Example.com', ['name' => 'Mama Novak']);
    User::factory()->create(['role' => 'parent', 'email' => 'no-consent@example.com']);
    User::factory()->create(['role' => 'child', 'parent_id' => $parent->id, 'name' => 'Otrok Novak', 'email' => 'otrok@example.com']);
    $internal = newsParent('test-family@example.com');
    $internal->family->forceFill(['is_internal' => true])->save();
    newsParent('admin@example.com', ['is_superadmin' => true]);
    newsParent('apple@example.com', ['password' => null])->forceFill(['email' => null])->save();
    DevicePushToken::create(['user_id' => $parent->id, 'expo_push_token' => 'ExponentPushToken[aaaaaaaaaaaaaaaa]', 'platform' => 'ios', 'locale' => 'de', 'last_seen_at' => now()]);

    expect(syncKlaviyo())->toMatchArray(['updated' => 0, 'subscribed' => 1]);
    expect(array_keys(importedProfiles()))->toBe(['mama@example.com'])
        ->and(importedProfiles()['mama@example.com'])->toMatchArray(['petprep_language' => 'de', 'petprep_sources' => ['app'], 'petprep_app_parent' => true, 'petprep_stage' => 'app'])
        ->and(json_encode(sentTo('bulk')[0]->data()))->not->toContain('Novak')
        ->and(subscribedOn())->toBe(['NEWS' => ['mama@example.com']]);
});

test('the stage follows the family: trial, then customer; a SANDBOX purchase does not count', function () {
    klaviyoFake();
    $parent = newsParent('kupec@example.com');
    $family = $parent->family;
    $family->forceFill(['trial_claimed_at' => now()])->save();
    $purchase = (new RealPetSubscription)->forceFill(['family_id' => $family->id, 'product_id' => 'x', 'environment' => 'SANDBOX', 'expires_at' => now()->addMonth()]);
    $purchase->save();
    syncKlaviyo();
    expect(importedProfiles()['kupec@example.com']['petprep_stage'])->toBe('trial');

    $purchase->forceFill(['environment' => 'PRODUCTION'])->save();
    klaviyoFake();
    syncKlaviyo();
    expect(importedProfiles()['kupec@example.com']['petprep_stage'])->toBe('customer');
});

test('the app\'s »Obvestite me« is no consent to news: the address does not go', function () {
    klaviyoFake();
    app(Phase2InterestService::class)->submit(User::factory()->create(['role' => 'parent', 'email' => 'mama@example.com']), Phase2PriceChoice::cases()[0], true, 'app@example.com');

    syncKlaviyo();
    expect(sentTo('bulk'))->toBeEmpty();
});

test('nobody who unsubscribed, here or in Klaviyo, is subscribed again', function () {
    klaviyoFake(known: [
        klaviyoProfile('Web@Example.com', ['consent' => 'SUBSCRIBED']),
        klaviyoProfile('left@example.com', ['consent' => 'UNSUBSCRIBED', 'suppression' => [['reason' => 'UNSUBSCRIBE', 'timestamp' => '2026-12-12T09:00:00']]]),
        klaviyoProfile('listleft@example.com', ['consent' => 'SUBSCRIBED', 'list_suppressions' => [['list_id' => 'SITE', 'timestamp' => '2026-12-12T09:00:00']]]),
        klaviyoProfile('waiting@example.com', ['consent' => 'PENDING']),
        klaviyoProfile('fresh@example.com', ['consent' => 'NEVER_SUBSCRIBED']),
    ]);
    foreach (['web', 'left', 'listleft', 'waiting', 'fresh'] as $who) {
        contactWithSignup("{$who}@example.com");
    }
    contactWithSignup('here@example.com', ['unsubscribed_at' => now()->subDay()]);

    expect(syncKlaviyo())->toMatchArray(['updated' => 3, 'subscribed' => 2]);
    expect(subscribedOn())->toBe(['EARLY' => ['web@example.com', 'fresh@example.com']]);

    // Asked once: the next run does not offer them again.
    klaviyoFake();
    syncKlaviyo();
    expect(sentTo('bulk'))->toBeEmpty();
});

test('unsubscribes from the account or any list are pulled first, with a 2 h overlap', function () {
    klaviyoFake(suppressed: [
        klaviyoProfile('Gone@Example.com', ['suppression' => [['reason' => 'UNSUBSCRIBE', 'timestamp' => '2026-12-12T09:00:00']], 'list_suppressions' => []]),
        klaviyoProfile('listgone@example.com', ['suppression' => [], 'list_suppressions' => [['list_id' => 'SITE', 'reason' => 'USER_SUPPRESSED', 'timestamp' => '2026-12-12T08:00:00']]]),
    ]);
    contactWithSignup('gone@example.com');
    contactWithSignup('listgone@example.com');

    expect(syncKlaviyo())->toMatchArray(['unsubscribed' => 2, 'subscribed' => 0]);
    expect(EmailContact::where('email', 'gone@example.com')->first()->unsubscribed_at->toIso8601String())->toBe('2026-12-12T09:00:00+00:00')
        ->and(EmailContact::where('email', 'listgone@example.com')->first()->unsubscribed_at->toIso8601String())->toBe('2026-12-12T08:00:00+00:00');
    expect(sentTo('profile-subscription'))->toBeEmpty()
        ->and(sentTo('greater-than(subscriptions.email.marketing.suppression.timestamp,2025-12-31T22:00:00Z)', 'GET'))->toHaveCount(1)
        ->and(sentTo('equals(subscriptions.email.marketing.list_suppressions.list_id,"SITE")', 'GET'))->toHaveCount(1);
    expect(Cache::get(EmailContactKlaviyoSync::CURSOR_KEY))->toBe('2026-12-24T10:00:00+00:00');
});

test('lists are created once, adopted by name, taken from the config, and made again when deleted', function () {
    klaviyoFake();
    contactWithSignup('a@example.com');
    syncKlaviyo();
    expect(collect(sentTo('/api/lists'))->map(fn (Request $r) => $r['data']['attributes'])->all())->toBe([
        ['name' => 'PetPrep · Zgodnji dostop', 'opt_in_process' => 'single_opt_in'],
        ['name' => 'PetPrep · Novice', 'opt_in_process' => 'single_opt_in'],
    ]);
    klaviyoFake();
    syncKlaviyo();
    expect(sentTo('/api/lists'))->toBeEmpty();

    // David deleted the early-access list: a new one is made and its people are offered to it.
    klaviyoFake(first: fn (Request $r, string $url) => match (true) {
        str_contains($url, '/api/lists') && $r->method() === 'POST' => Http::response(['data' => ['id' => 'EARLY2']], 201),
        str_ends_with($url, 'page[size]=10') => Http::response(['data' => [['id' => 'NEWS']]]),
        default => null,
    });
    syncKlaviyo();
    expect(subscribedOn())->toBe(['EARLY2' => ['a@example.com']]);

    KlaviyoObject::query()->delete();
    config(['services.klaviyo.list_id' => 'MINE']);
    klaviyoFake(first: fn (Request $r, string $url) => str_contains($url, '/api/lists') && str_contains($url, 'equals(name') ? Http::response(['data' => [['id' => 'FOUND']]]) : null);
    syncKlaviyo();
    expect(sentTo('/api/lists'))->toBeEmpty()
        ->and(KlaviyoObject::where('kind', 'list')->pluck('klaviyo_id', 'key')->all())->toBe(['newsletter' => 'FOUND']);
});

test('segments are made once for the languages in use; every one requires the subscription', function () {
    klaviyoFake();
    contactWithSignup('a@example.com');
    contactWithSignup('b@example.com', [], ['locale' => 'de']);

    expect(syncKlaviyo()['segments'])->toBe(KlaviyoCatalog::MAX_NEW_SEGMENTS_PER_RUN);
    $made = collect(sentTo('/api/segments'));
    klaviyoFake();
    syncKlaviyo();
    $made = $made->merge(sentTo('/api/segments'))->map(fn (Request $r) => $r['data']['attributes']);
    klaviyoFake();
    expect(syncKlaviyo()['segments'])->toBe(0);

    expect($made)->toHaveCount(11)
        ->and($made->pluck('name'))->toContain('PetPrep · Jezik SL', 'PetPrep · Jezik DE')->not->toContain('PetPrep · Jezik EN');
    foreach ($made as $segment) {
        $groups = $segment['definition']['condition_groups'];
        expect($groups)->each(fn ($g) => $g->conditions->toHaveCount(1)); // groups are ANDed, conditions in a group ORed
        $consent = $groups[0]['conditions'][0]['consent']['consent_status']['subscription'];
        expect($consent)->toBe('subscribed');
    }
});

test('a refused segment never fails the sync of the contacts', function () {
    klaviyoFake(first: fn (Request $r, string $url) => str_contains($url, '/api/segments') ? Http::response(['errors' => [['code' => 'throttled']]], 429) : null);
    contactWithSignup('a@example.com');

    expect(syncKlaviyo())->toMatchArray(['subscribed' => 1, 'segments' => 0]);
    expect(KlaviyoObject::where('kind', 'segment')->count())->toBe(0);
});

test('one refused address is isolated and skipped until it changes; the others go through', function (string $endpoint) {
    klaviyoFake(first: fn (Request $r, string $url) => str_contains($url, $endpoint) && str_contains($r->body(), 'bad@') ? Http::response(['errors' => [['code' => 'invalid', 'detail' => 'bad@example.com']]], 400) : null);
    foreach (['one', 'bad', 'two', 'three'] as $who) {
        contactWithSignup("{$who}@example.com");
    }
    expect(syncKlaviyo())->toMatchArray(['subscribed' => 3, 'skipped' => 1]);
    expect(EmailContact::where('email', 'bad@example.com')->first()->provider_synced_at)->toBeNull();

    klaviyoFake();
    syncKlaviyo();
    expect(sentTo('bulk'))->toBeEmpty();
})->with(['profile-bulk-import-jobs', 'profile-subscription-bulk-create-jobs']);

test('a person Klaviyo already has, or with two consents, gets the earliest date: Klaviyo refuses a later one', function () {
    klaviyoFake(known: [klaviyoProfile('early@example.com', ['consent' => 'SUBSCRIBED', 'consent_timestamp' => '2026-10-06T13:40:42.919197+00:00'])]);
    contactWithSignup('early@example.com');
    $c = contactWithSignup('two@example.com');
    EmailSignup::factory()->create(['email_contact_id' => $c->id, 'purpose' => 'newsletter', 'source' => 'real_cost', 'consent_version' => '2026-11', 'created_at' => Carbon::parse('2026-12-20 08:00:00', 'UTC')]);

    expect(syncKlaviyo())->toMatchArray(['skipped' => 0]);
    $dates = collect(sentTo('profile-subscription-bulk-create-jobs'))->flatMap(fn (Request $r) => collect($r['data']['attributes']['profiles']['data'])
        ->map(fn (array $p) => $p['attributes']['email'].' '.$p['attributes']['subscriptions']['email']['marketing']['consented_at']))->all();
    expect($dates)->toBe(['early@example.com 2026-10-06T13:40:42Z', 'two@example.com 2026-12-01T08:00:00Z', 'two@example.com 2026-12-01T08:00:00Z']);
});

test('the reason of a refusal is logged without an address or a quoted value', function () {
    $e = new KlaviyoException('profiles', 400, ['invalid'], KlaviyoException::reasons([
        ['detail' => "Invalid email address bad@example.com for 'Ana Novak'.", 'source' => ['pointer' => '/data/attributes/profiles/data/3/attributes/email']],
        ['detail' => ['no text'], 'source' => ['pointer' => 'bad@example.com']],
    ]));

    expect($e->getMessage())->toBe('Klaviyo profiles answered HTTP 400 (invalid): Invalid email address […] for […]. at /data/attributes/profiles/data/3/attributes/email');
});

test('a 429 or a missing scope stops the run for a retry; errors never carry the body', function (int $status) {
    klaviyoFake(first: fn (Request $r, string $url) => str_contains($url, 'profile-bulk-import-jobs') ? Http::response(['errors' => [['code' => 'some_code', 'detail' => 'bad@example.com is refused']]], $status) : null);
    contactWithSignup('bad@example.com');
    try {
        (new SyncEmailContactsToKlaviyo)->handle(app(EmailContactKlaviyoSync::class));
        $this->fail('expected KlaviyoException');
    } catch (KlaviyoException $e) {
        expect($e->getMessage())->not->toContain('@')->toContain((string) $status)->toContain('some_code');
    }
    expect(KlaviyoProfile::count())->toBe(0);
})->with([429, 403]);

test('a deleted account or a changed e-mail deletes the old Klaviyo profile', function () {
    klaviyoFake();
    $gone = newsParent('gone@example.com');
    $moved = newsParent('before@example.com');
    syncKlaviyo();

    app(AccountDeletionService::class)->deleteParentAccount($gone);
    $moved->update(['email' => 'after@example.com']);
    Queue::fake();
    klaviyoFake();
    expect(syncKlaviyo())->toMatchArray(['deleted' => 2, 'subscribed' => 1]);

    Queue::assertPushed(DeleteKlaviyoProfile::class, 2);
    expect(KlaviyoProfile::pluck('email')->all())->toBe(['after@example.com']);
});

test('a contact erased by an admin stays out while the app account remains; a new website sign-up brings it back', function () {
    Queue::fake();
    klaviyoFake();
    User::factory()->create(['role' => 'parent', 'email' => 'mama@example.com']);
    $contact = contactWithSignup('mama@example.com');
    syncKlaviyo();
    $contact->delete();
    Queue::assertPushed(DeleteKlaviyoProfile::class, 1);

    klaviyoFake();
    syncKlaviyo();
    expect(sentTo('bulk'))->toBeEmpty();

    $this->travel(1)->day();
    contactWithSignup('mama@example.com', [], ['created_at' => now()->subMinute()]);
    klaviyoFake();
    syncKlaviyo();
    expect(subscribedOn())->toBe(['EARLY' => ['mama@example.com']]);
});

test('an admin can stop sending a parent who objects', function () {
    Queue::fake();
    klaviyoFake();
    $parent = newsParent('mama@example.com');
    syncKlaviyo();
    $this->actingAs(User::factory()->create(['role' => 'parent', 'is_superadmin' => true]));

    Livewire::test(EditUser::class, ['record' => $parent->id])->assertActionVisible('stopKlaviyo')->callAction('stopKlaviyo')->assertActionHidden('stopKlaviyo');
    Queue::assertPushed(DeleteKlaviyoProfile::class, fn (DeleteKlaviyoProfile $j) => $j->email === 'mama@example.com');

    klaviyoFake();
    syncKlaviyo();
    expect(sentTo('bulk'))->toBeEmpty();
});

test('withdrawing »Obvestite me« leaves the news of the parent alone', function () {
    Queue::fake();
    klaviyoFake();
    $parent = newsParent('mama@example.com');
    $service = app(Phase2InterestService::class);
    $service->submit($parent, Phase2PriceChoice::cases()[0], true, 'mama@example.com');
    syncKlaviyo();

    $service->withdraw($parent);
    syncKlaviyo();
    Queue::assertNotPushed(DeleteKlaviyoProfile::class);
    expect($parent->fresh()->news_consent_at)->not->toBeNull();
});

test('--fresh sends everything again but keeps the exclusions', function () {
    klaviyoFake();
    contactWithSignup('a@example.com');
    syncKlaviyo();
    KlaviyoProfile::create(['email' => 'out@example.com', 'excluded_at' => now()]);

    Queue::fake();
    $this->artisan('klaviyo:sync-contacts', ['--fresh' => true])->assertSuccessful();
    expect(KlaviyoProfile::pluck('email')->all())->toBe(['out@example.com'])->and(KlaviyoObject::count())->toBe(0);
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

    $out = app(KlaviyoClient::class)->suppressedSince(now()->subDay(), ['LIST1']);
    expect(array_keys($out))->toBe(['p2@example.com']);
    expect(Http::recorded(fn (Request $r) => $r->url() === $next))->toHaveCount(1);
});

test('a foreign next link is never followed with our key', function () {
    Http::fake(['*' => Http::response(['data' => [], 'links' => ['next' => 'https://evil.example/api/profiles?page=2']])]);

    expect(fn () => app(KlaviyoClient::class)->suppressedSince(now()->subDay(), ['LIST1']))->toThrow(KlaviyoException::class);
    Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'evil.example'));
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

test('an objection is not lifted by »Obvestite me« and never revives an older consent', function () {
    Queue::fake();
    klaviyoFake();
    $parent = newsParent('mama@example.com');
    contactWithSignup('mama@example.com', [], ['purpose' => 'newsletter', 'consent_version' => '2026-11']);
    syncKlaviyo();
    KlaviyoProfile::exclude('mama@example.com');

    $this->travel(1)->day();
    app(Phase2InterestService::class)->submit($parent, Phase2PriceChoice::cases()[0], true, 'mama@example.com');
    klaviyoFake();
    syncKlaviyo();
    expect(sentTo('bulk'))->toBeEmpty();

    // A new website sign-up is sent, with its own consent only and nothing from the app account.
    $this->travel(1)->day();
    app(EmailSignupService::class)->recordSignup(['email' => 'mama@example.com', 'consent_version' => 'ea-2026-11', 'purpose' => 'early_access', 'source' => 'early_access_form']);
    klaviyoFake();
    syncKlaviyo();
    expect(subscribedOn())->toBe(['EARLY' => ['mama@example.com']])
        ->and(importedProfiles()['mama@example.com'])->toMatchArray(['petprep_app_parent' => false, 'petprep_sources' => ['early_access_form']]);
});

test('an objection survives a changed e-mail', function () {
    Queue::fake();
    klaviyoFake();
    $parent = newsParent('mama@example.com');
    syncKlaviyo();
    KlaviyoProfile::exclude('mama@example.com');
    $parent->refresh()->update(['email' => 'nova@example.com']);

    klaviyoFake();
    syncKlaviyo();
    expect(sentTo('bulk'))->toBeEmpty()->and(KlaviyoProfile::count())->toBe(0);

    // A newer website sign-up with the new address counts.
    $this->travel(1)->day();
    contactWithSignup('nova@example.com', [], ['created_at' => now()]);
    klaviyoFake();
    syncKlaviyo();
    expect(subscribedOn())->toBe(['EARLY' => ['nova@example.com']]);
});

test('our own families and superadmins do not leave through a website contact either', function () {
    klaviyoFake();
    User::factory()->create(['role' => 'parent', 'email' => 'internal@example.com'])->family->forceFill(['is_internal' => true])->save();
    User::factory()->create(['role' => 'parent', 'email' => 'boss@example.com', 'is_superadmin' => true]);
    contactWithSignup('internal@example.com');
    contactWithSignup('boss@example.com');

    syncKlaviyo();
    expect(sentTo('bulk'))->toBeEmpty();
});

test('the consent box at sign-up is optional and stored only when ticked', function () {
    $body = ['name' => 'Ana', 'password' => 'Varno1Geslo', 'password_confirmation' => 'Varno1Geslo', 'accept_terms' => true];
    $this->postJson('/api/register', [...$body, 'email' => 'brez@petprep.si'])->assertCreated();
    $this->postJson('/api/register', [...$body, 'email' => 'ne@petprep.si', 'news_consent' => false])->assertCreated();
    $this->postJson('/api/register', [...$body, 'email' => 'da@petprep.si', 'news_consent' => true])->assertCreated();

    expect(User::whereNotNull('news_consent_at')->pluck('news_consent_version', 'email')->all())->toBe(['da@petprep.si' => NewsConsentService::VERSION]);
});

test('a parent changes the consent in the settings; no means no news at all, yes works again', function () {
    Queue::fake();
    klaviyoFake();
    $parent = User::factory()->create(['role' => 'parent', 'email' => 'mama@example.com']);
    contactWithSignup('mama@example.com');
    Sanctum::actingAs($parent, ['parent']);
    $this->getJson('/api/user')->assertOk()->assertJsonPath('news_consent', false);

    $this->patchJson('/api/parent/settings', ['news_consent' => true])->assertOk()->assertJsonPath('settings.news_consent', true);
    syncKlaviyo();
    expect(subscribedOn())->toBe(['EARLY' => ['mama@example.com'], 'NEWS' => ['mama@example.com']]);

    $this->travel(1)->hour();
    $this->patchJson('/api/parent/settings', ['news_consent' => false])->assertOk()->assertJsonPath('settings.news_consent', false);
    Queue::assertPushed(DeleteKlaviyoProfile::class, 1);
    klaviyoFake();
    syncKlaviyo();
    expect(sentTo('bulk'))->toBeEmpty();

    $this->travel(1)->hour();
    $this->patchJson('/api/parent/settings', ['news_consent' => true])->assertOk();
    klaviyoFake();
    syncKlaviyo();
    expect(subscribedOn())->toBe(['NEWS' => ['mama@example.com']]);
});

test('a child cannot give the consent', function () {
    $parent = User::factory()->create(['role' => 'parent']);
    Sanctum::actingAs($child = User::factory()->create(['role' => 'child', 'parent_id' => $parent->id]), ['child']);
    $this->patchJson('/api/parent/settings', ['news_consent' => true])->assertForbidden();
    expect($child->fresh()->news_consent_at)->toBeNull();
});

test('an unsubscribe in Klaviyo switches the consent in the app off; only a later yes brings the person back', function (string $reason, array $expected) {
    Queue::fake();
    klaviyoFake();
    $parent = newsParent('mama@example.com');
    contactWithSignup('mama@example.com');
    syncKlaviyo();

    $this->travel(1)->hour();
    $left = klaviyoProfile('mama@example.com', ['consent' => 'UNSUBSCRIBED', 'suppression' => [['reason' => $reason, 'timestamp' => now()->toIso8601String()]]]);
    klaviyoFake(suppressed: [$left], known: [$left]);
    syncKlaviyo();
    expect($parent->fresh()->news_consent_at)->toBeNull()->and(subscribedOn())->toBe([]);

    $this->travel(1)->day();
    app(NewsConsentService::class)->set($parent->refresh(), true);
    klaviyoFake(known: [$left]);
    syncKlaviyo();
    expect(subscribedOn())->toBe($expected);
})->with([['UNSUBSCRIBE', ['NEWS' => ['mama@example.com']]], ['SPAM_COMPLAINT', []]]);

test('an unsubscribed person gets no profile update any more', function () {
    klaviyoFake();
    $parent = User::factory()->create(['role' => 'parent', 'email' => 'mama@example.com']);
    contactWithSignup('mama@example.com');
    syncKlaviyo();

    $this->travel(1)->hour();
    $parent->family->forceFill(['trial_claimed_at' => now()])->save();
    klaviyoFake(suppressed: [klaviyoProfile('mama@example.com', ['consent' => 'UNSUBSCRIBED', 'suppression' => [['reason' => 'UNSUBSCRIBE', 'timestamp' => now()->toIso8601String()]]])]);
    syncKlaviyo();
    expect(sentTo('bulk'))->toBeEmpty()->and(KlaviyoProfile::count())->toBe(1);
});

test('a yes in the app after an unsubscribe does not revive the older website sign-up', function () {
    klaviyoFake(known: [klaviyoProfile('mama@example.com', ['consent' => 'UNSUBSCRIBED', 'suppression' => [['reason' => 'UNSUBSCRIBE', 'timestamp' => '2026-12-10T08:00:00']]])]);
    $contact = contactWithSignup('mama@example.com');
    $parent = newsParent('mama@example.com');

    syncKlaviyo();
    expect(subscribedOn())->toBe(['NEWS' => ['mama@example.com']])
        ->and($contact->fresh()->unsubscribed_at->toDateString())->toBe('2026-12-10')
        ->and($parent->fresh()->news_consent_at)->not->toBeNull();
});

test('the consent in the app waits until the address is confirmed', function () {
    klaviyoFake();
    $parent = newsParent('typo@example.com', ['email_verified_at' => null]);
    syncKlaviyo();
    expect(sentTo('bulk'))->toBeEmpty();

    $parent->forceFill(['email_verified_at' => now()])->save();
    syncKlaviyo();
    expect(subscribedOn())->toBe(['NEWS' => ['typo@example.com']]);
});

test('an unsubscribe found in Klaviyo is remembered, also for another Klaviyo account', function () {
    klaviyoFake(known: [klaviyoProfile('left@example.com', ['consent' => 'UNSUBSCRIBED'])]);
    $contact = contactWithSignup('left@example.com');
    syncKlaviyo();
    expect($contact->fresh()->unsubscribed_at)->not->toBeNull();

    app(EmailContactKlaviyoSync::class)->forgetState();
    klaviyoFake();
    syncKlaviyo();
    expect(subscribedOn())->toBe([]);
});

test('a network error is retried and carries no address', function () {
    Http::swap(new HttpFactory);
    Http::fake(fn () => throw new ConnectionException('cURL error 7 for https://a.klaviyo.com/api/profiles?filter=secret.person%40example.com'));
    try {
        app(KlaviyoClient::class)->marketingStatus(['secret.person@example.com']);
        $this->fail('expected KlaviyoException');
    } catch (KlaviyoException $e) {
        expect((string) $e)->not->toContain('secret.person')->and($e->isRetryable())->toBeTrue()->and($e->getPrevious())->toBeNull();
    }
});

test('a request Klaviyo refuses for everyone fails the run and nobody is marked as done', function (string $endpoint) {
    klaviyoFake(first: fn (Request $r, string $url) => str_contains($url, $endpoint) ? Http::response(['errors' => [['code' => 'invalid']]], 400) : null);
    contactWithSignup('a@example.com');
    contactWithSignup('b@example.com');
    expect(fn () => syncKlaviyo())->toThrow(KlaviyoException::class);

    klaviyoFake();
    syncKlaviyo();
    expect(subscribedOn())->toBe(['EARLY' => ['a@example.com', 'b@example.com']]);
})->with(['profile-bulk-import-jobs', 'profile-subscription-bulk-create-jobs']);

test('a sign-up between a deletion and its job is sent again after the job', function () {
    Queue::fake();
    klaviyoFake();
    contactWithSignup('x@example.com')->delete();
    contactWithSignup('x@example.com');
    syncKlaviyo();

    klaviyoFake();
    Queue::pushed(DeleteKlaviyoProfile::class)->first()->handle(app(KlaviyoClient::class));
    syncKlaviyo();
    expect(subscribedOn())->toBe(['EARLY' => ['x@example.com']]);
});
