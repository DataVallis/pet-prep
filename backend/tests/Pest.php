<?php

use App\Enums\BreedType;
use App\Enums\Species;
use App\Models\AppSetting;
use App\Models\FamilyMember;
use App\Models\Pet;
use App\Models\PetMedia;
use App\Models\QuietHours;
use App\Models\User;
use App\Services\AppSettingsService;
use App\Services\BehaviourEventService;
use App\Services\HygieneEventService;
use Database\Seeders\BreedConfigsSeeder;
use Database\Seeders\BreedStageParamsSeeder;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a
| specific TestCase class, so tests may extend that class as needed.
|
*/

uses(TestCase::class, RefreshDatabase::class)->in('Feature', 'Unit');
// The 12-week journey (opt-in, .github/workflows/journey.yml) commits as it goes: one
// test-long transaction would keep every dead `pets` row version and slow the run down.
uses(TestCase::class, DatabaseTruncation::class)->in('Journey');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet
| certain conditions. You may use the Expectation API to "expect" that
| a given value meets a given condition. We call these "expectations".
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have helper functions
| that you always need to register. These functions will always be available
| to your tests.
|
*/

// Disable rate limiting in tests so functional tests aren't blocked
// by the throttle middleware (rate limits are tested separately).
beforeEach(function () {
    $this->withoutMiddleware([ThrottleRequests::class]);
});

/**
 * Authenticate as $user through Sanctum with the token ability of their role
 * (`parent` / `child`, M2-03) — what a real login issues. Replaces
 * Sanctum::actingAs($user), whose mock token throws on an unexpected
 * ability instead of answering 403.
 */
function actingAsRole(User $user): User
{
    test()->actingAs($user, 'sanctum');

    return $user;
}

// Helper to seed breed configs in tests — the real (production) seeder, so
// tests always run against the canonical tunables (M1-06). Only the
// breed_configs rows: without life-stage data (M5-R01) a pet keeps the
// pre-M5 rules (breed feed windows, daily_steps_required), which the older
// game-loop tests are written against. Life-stage tests call
// seedLifeStageData() (or seedBreedConfigs() + seedStageParams()).
function seedBreedConfigs(): void
{
    (new BreedConfigsSeeder)->seedConfigs();
}

/**
 * The sourced life-stage rows (M5-R01, BreedStageParamsSeeder) for the seeded breeds.
 */
function seedStageParams(): void
{
    (new BreedStageParamsSeeder)->run();
}

/**
 * Everything the production deploy seeds: breed configs + life-stage data.
 */
function seedLifeStageData(): void
{
    (new BreedConfigsSeeder)->run();
}

// ─────────────────────────────────────────────────────────────────────────
// Breed lists read from code (David 2026-10-15): a test never spells out the
// full list of breeds — a new breed run must not have to edit other breeds'
// test files. The enum (BreedType, its case order) and BreedConfigsSeeder
// (sort_order) are the sources of truth.
// ─────────────────────────────────────────────────────────────────────────

/**
 * The breed_configs slugs of every breed of $species in enum order, without $except.
 *
 * @return list<string>
 */
function breedSlugsOf(Species $species, string ...$except): array
{
    return array_values(array_diff(
        array_map(fn (BreedType $b) => $b->slug(), BreedType::forSpecies($species)),
        $except,
    ));
}

/** The BreedConfigsSeeder row of a breed (by slug or enum value). */
function seededBreedConfig(string $breed): array
{
    $slug = BreedType::tryFrom($breed)?->slug() ?? $breed;
    $row = collect(BreedConfigsSeeder::configs())->firstWhere('breed_slug', $slug);
    expect($row)->not->toBeNull("no BreedConfigsSeeder row for {$breed}");

    return $row;
}

/**
 * The `breed` order GET /api/breeds must return for the seeded catalogue:
 * species in Species order, the free breed first, then sort_order (the rule of
 * BreedCatalogService::load, read from the seeder — never typed out).
 *
 * @param  list<Species>  $species
 * @return list<string>
 */
function seededCatalogueOrder(array $species = [Species::Dog]): array
{
    $speciesOrder = array_flip(Species::values());

    return collect(BreedConfigsSeeder::configs())
        ->map(fn (array $c) => ['breed' => BreedType::fromSlug($c['breed_slug']), 'premium' => (bool) $c['premium_unlock'], 'sort' => (int) $c['sort_order'], 'slug' => $c['breed_slug']])
        ->filter(fn (array $r) => $r['breed'] !== null && in_array($r['breed']->species(), $species, true))
        ->sort(fn (array $a, array $b) => [$speciesOrder[$a['breed']->species()->value], $a['premium'], $a['sort'], $a['slug']]
            <=> [$speciesOrder[$b['breed']->species()->value], $b['premium'], $b['sort'], $b['slug']])
        ->map(fn (array $r) => $r['breed']->value)
        ->values()
        ->all();
}

/**
 * A /api/breeds list is the whole seeded catalogue in order (every breed, so
 * a new breed is covered automatically) and $breed comes right after
 * $previous. Returns $breed's index for the breed's own payload checks.
 *
 * @param  list<array<string, mixed>>  $breeds
 * @param  list<Species>  $species
 */
function expectListedAfter(array $breeds, string $breed, string $previous, array $species = [Species::Dog]): int
{
    $order = array_column($breeds, 'breed');
    expect($order)->toBe(seededCatalogueOrder($species));

    $index = array_search($breed, $order, true);
    expect($index)->toBeInt("{$breed} is not listed")
        ->and($order[$index - 1] ?? null)->toBe($previous);

    return $index;
}

/**
 * Stop random hygiene events (M1-05) and behaviour events (M5-R02 puppy
 * accidents, chewing — they are messes too) for a pet in tests that are
 * about something else: marks every day up to 2999 as already scheduled and
 * starts the puppy's bladder clock in 2999 (a take-out restarts it).
 */
function disableHygieneEvents(Pet $pet): Pet
{
    Pet::whereKey($pet->id)->update([
        'hygiene_scheduled_through' => '2999-12-31',
        'behaviour_scheduled_through' => '2999-12-31',
        'potty_clock_started_at' => '2999-12-31 00:00:00',
    ]);

    return $pet->refresh();
}

/**
 * Set a family's quiet hours exactly to $attributes (fields left out are
 * null, is_active defaults to true) — what `QuietHours::create()` did before
 * every family got a default row (fix/quiet-hours-default, 2026-10-08).
 * Pass `parent_id` and/or `family_id` like the old create() call.
 */
/**
 * School window on all seven days (David 2026-11-22: the default is Mon–Fri).
 * For fixtures written when the school window applied every day whose subject
 * is not the weekday rule (DST nights, illness, scheduling, snapshots) — spread
 * into setQuietHours([... ] + QH_SCHOOL_EVERY_DAY).
 */
const QH_SCHOOL_EVERY_DAY = ['school_days' => [1, 2, 3, 4, 5, 6, 7]];

function setQuietHours(array $attributes): QuietHours
{
    $familyId = $attributes['family_id']
        ?? (isset($attributes['parent_id']) ? FamilyMember::where('user_id', $attributes['parent_id'])->value('family_id') : null);
    $values = array_merge(
        ['school_start' => null, 'school_end' => null, 'bedtime_start' => null, 'bedtime_end' => null, 'is_active' => true],
        $attributes,
    );

    $row = ($familyId !== null ? QuietHours::where('family_id', $familyId)->first() : null)
        ?? (isset($attributes['parent_id']) ? QuietHours::where('parent_id', $attributes['parent_id'])->first() : null);
    if ($row === null) {
        return QuietHours::create($values);
    }

    $row->update(array_merge($values, $familyId !== null ? ['family_id' => $familyId] : []));

    return $row->refresh();
}

/**
 * A family whose parent switched quiet hours off (is_active = false): no
 * quiet time at all — tests written before every family had night quiet
 * hours (2026-10-08). Accepts the pet or any family member.
 */
function withoutQuietHours(Pet|User $subject): void
{
    $familyId = $subject instanceof Pet
        ? $subject->family_id
        : FamilyMember::where('user_id', $subject->id)->value('family_id');

    QuietHours::where('family_id', $familyId)->update(['is_active' => false]);
}

/**
 * Pin the behaviour-event RNG salt (M5-R02 chewing) so draws are reproducible.
 */
function useBehaviourSalt(string $salt = 'test-salt'): BehaviourEventService
{
    app()->forgetInstance(BehaviourEventService::class);
    $service = app()->makeWith(BehaviourEventService::class, ['seedSalt' => $salt]);
    app()->instance(BehaviourEventService::class, $service);

    return $service;
}

/**
 * Pin the hygiene-event RNG salt so schedules are reproducible in a test.
 */
function useHygieneSalt(string $salt = 'test-salt'): HygieneEventService
{
    $service = new HygieneEventService($salt);
    app()->instance(HygieneEventService::class, $service);

    return $service;
}

function createParentUser(array $attributes = []): User
{
    return User::factory()->create(array_merge([
        'role' => 'parent',
    ], $attributes));
}

function createChildUser(array $attributes = []): User
{
    return User::factory()->create(array_merge([
        'role' => 'child',
    ], $attributes));
}

/*
|--------------------------------------------------------------------------
| Webhook signing helpers
|--------------------------------------------------------------------------
| A real ED25519 key pair stands in for fal.ai: its public key is served
| from a faked JWKS endpoint and every test webhook is signed with it.
*/

function falTestKeyPair(): string
{
    static $keyPair = null;

    return $keyPair ??= sodium_crypto_sign_keypair();
}

function fakeFalJwks(?string $keyPair = null): void
{
    $public = sodium_crypto_sign_publickey($keyPair ?? falTestKeyPair());
    $x = rtrim(strtr(base64_encode($public), '+/', '-_'), '=');

    Http::fake([
        'rest.fal.ai/.well-known/jwks.json' => Http::response(['keys' => [['kty' => 'OKP', 'crv' => 'Ed25519', 'x' => $x]]]),
    ]);
}

/**
 * Send a webhook signed like fal.ai does.
 *
 * @param  array<string, mixed>  $body
 * @param  array<string, string>  $headerOverrides
 */
function sendFalWebhook(array $body, array $headerOverrides = [], ?string $keyPair = null, ?int $timestamp = null)
{
    $raw = json_encode($body);
    $requestId = (string) ($body['request_id'] ?? '');
    $userId = 'user-123';
    $timestamp = (string) ($timestamp ?? now()->timestamp);

    $message = implode("\n", [$requestId, $userId, $timestamp, hash('sha256', $raw)]);
    $signature = bin2hex(sodium_crypto_sign_detached($message, sodium_crypto_sign_secretkey($keyPair ?? falTestKeyPair())));

    $headers = array_merge([
        'X-Fal-Webhook-Request-Id' => $requestId,
        'X-Fal-Webhook-User-Id' => $userId,
        'X-Fal-Webhook-Timestamp' => $timestamp,
        'X-Fal-Webhook-Signature' => $signature,
    ], $headerOverrides);

    $server = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'];
    foreach ($headers as $name => $value) {
        $server['HTTP_'.strtoupper(str_replace('-', '_', $name))] = $value;
    }

    return Pest\Laravel\call('POST', '/api/webhooks/fal-ai', [], [], [], $server, $raw);
}

/**
 * Fix 2026-10-28: key / pose images are queued at fal — answer every submitted one
 * (pet slots and look rows: running, request id, no result yet) with a successful
 * signed webhook (`payload.images[0].url` = $urlPrefix.<request id>.jpg), in submit
 * order. A stored image can queue more key / pose images, so this loops until none
 * is waiting. Returns how many webhooks were sent.
 */
function completeFalKeyImages(string $urlPrefix = 'https://v3.fal.media/files/sm/'): int
{
    $done = 0;

    for ($round = 0; $round < 8; $round++) {
        $rows = PetMedia::query()->whereIn('kind', ['keyframe', 'pose'])
            ->where('status', 'running')->whereNotNull('request_id')->whereNull('source_url')
            ->orderBy('updated_at')->orderBy('id')->get();

        if ($rows->isEmpty()) {
            break;
        }

        foreach ($rows as $row) {
            sendFalWebhook([
                'request_id' => $row->request_id,
                'status' => 'OK',
                'payload' => ['images' => [['url' => $urlPrefix.$row->request_id.'.jpg']], 'description' => ''],
            ])->assertOk();
            $done++;
        }
    }

    return $done;
}

/**
 * A real PNG (GD) of $width × $height — fal image answers must decode (M5-R11 breed portraits).
 */
function fakePngBytes(int $width = 1024, int $height = 1024): string
{
    $image = imagecreatetruecolor($width, $height);
    imagefill($image, 0, 0, imagecolorallocate($image, 243, 245, 242));
    ob_start();
    imagepng($image);

    return (string) ob_get_clean();
}

/**
 * Fake a synchronous fal image call (FalGateway::run → https://fal.run/{endpoint})
 * answering one image on the fal media host, and that file's download. Combine
 * with Http::preventStrayRequests(); pass $status ≠ 200 for a fal error answer.
 */
function fakeFalImageRun(string $endpoint = 'fal-ai/nano-banana-pro', ?string $bytes = null, int $status = 200, string $file = 'portrait.png'): string
{
    $url = "https://v3.fal.media/files/test/{$file}";

    $bytes ??= fakePngBytes();

    // Closures: a fresh response per request (a shared one has its body stream read once).
    Http::fake([
        "fal.run/{$endpoint}" => fn () => $status === 200
            ? Http::response(['images' => [['url' => $url]]], 200, ['x-fal-request-id' => 'req-'.$file])
            : Http::response(['detail' => 'error'], $status),
        "v3.fal.media/files/test/{$file}" => fn () => Http::response($bytes, 200, ['Content-Type' => 'image/png']),
    ]);

    return $url;
}

/**
 * M5-R21: the admin switch "unique AI media per pet" (default off = paid
 * breeds share the media of their breed + colour).
 */
function useUniquePetMedia(bool $on): void
{
    AppSetting::updateOrCreate(
        ['key' => AppSettingsService::UNIQUE_MEDIA_KEY],
        ['value' => ['enabled' => $on]],
    );
    Cache::forget(AppSettingsService::cacheKey(AppSettingsService::UNIQUE_MEDIA_KEY));
}

/**
 * David 2026-11-22: the admin switch »Validation signals« (default off). Tests of the signals
 * themselves set `everyone`; ValidationSignalsSwitchTest covers the modes.
 *
 * @param  list<int>  $testParentIds
 */
function useValidationSignals(string $mode = 'everyone', array $testParentIds = []): void
{
    AppSetting::updateOrCreate(
        ['key' => AppSettingsService::VALIDATION_SIGNALS_KEY],
        ['value' => ['mode' => $mode, 'test_parent_ids' => $testParentIds]],
    );
    Cache::forget(AppSettingsService::cacheKey(AppSettingsService::VALIDATION_SIGNALS_KEY));
}

/**
 * M5-T08: turn the state media (key images, seamless loops, transitions) on
 * for a test. phpunit.xml sets AI_STATE_MEDIA_ENABLED=false so the tests of
 * the pre-M5-T08 pipeline keep their numbers; production default is on.
 * M5-T08b: this is the no-row default of the /admin switch
 * (`app_settings.state_media`, AppSettingsService::stateMedia()); a stored row wins.
 */
function useStateMedia(bool $on = true): void
{
    config(['media.state_media.enabled' => $on]);
}

/**
 * Clip quality check (David 2026-10-23): phpunit.xml sets AI_QUALITY_CHECK_MODE=off (a
 * downloaded clip is stored at once, as before); tests about the check pick a mode
 * (off | shadow | enforce — QA #363 M1).
 */
function useQualityCheck(string $mode = 'enforce'): void
{
    config(['media.quality_check.mode' => $mode]);
}

/**
 * M5-T09 / T10: the school / game phase clips of state-media pets (config
 * media.state_media.phase_clips). Off = only the M5-T08 set (StateMediaTest);
 * PhaseClipsTest turns them on.
 *
 * @param  list<string>  $groups
 */
function usePhaseClips(bool $on = true, array $groups = ['ball', 'wand', 'school']): void
{
    config(['media.state_media.phase_clips' => $on ? $groups : []]);
}
