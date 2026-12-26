<?php

use App\Enums\AppFeature;
use App\Enums\CertificateOutcome;
use App\Enums\CertificateReason;
use App\Enums\FeatureMode;
use App\Enums\PushType;
use App\Enums\StoryPath;
use App\Events\PetUpdated;
use App\Models\ChallengeCertificate;
use App\Models\ChapterCredit;
use App\Models\Pet;
use App\Models\PetCaretaker;
use App\Models\PetDailyWalk;
use App\Models\PurchaseEvent;
use App\Models\PushNotification;
use App\Models\User;
use App\Services\AccountExportService;
use App\Services\AppSettingsService;
use App\Services\ChapterService;
use App\Services\ChapterWishService;
use App\Services\NotificationService;
use App\Services\Push\ExpoPushClient;
use App\Services\StoryService;
use Illuminate\Database\QueryException;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

/*
|--------------------------------------------------------------------------
| M6-C08a (CHAPTERS_SPEC §4a, David 2026-12-26): the closing screen »Vajina zgodba«.
| Born 2026-10-05 08:00 UTC, chapter 1 ends 2026-12-28 08:00 UTC; »now« is 2026-12-30.
|--------------------------------------------------------------------------
*/

const STORY_NOW = '2026-12-30 10:00:00';

beforeEach(function () {
    Queue::fake();
    Storage::fake('certificates');
    seedLifeStageData();
    $this->withoutMiddleware([ThrottleRequests::class]);
});

function storySwitch(FeatureMode $mode = FeatureMode::Everyone): void
{
    app(AppSettingsService::class)->updateAppFeatures(User::factory()->parent()->create(), [AppFeature::StoryClosing->value => $mode], []);
}

function storyCertificate(Pet $pet, User $child, int $chapter = 1, bool $passed = true): ChallengeCertificate
{
    return ChallengeCertificate::forceCreate([
        'pet_id' => $pet->id, 'child_user_id' => $child->id, 'family_id' => $pet->family_id, 'chapter' => $chapter,
        'species' => $pet->species, 'breed_type' => $pet->breed_type,
        'outcome' => $passed ? CertificateOutcome::Certificate : CertificateOutcome::Report,
        'reason' => $passed ? null : CertificateReason::LowScore,
        'care_score' => $passed ? 88 : 40, 'number' => $passed ? 'PP-2026-'.str_pad((string) random_int(1, 99999), 5, '0', STR_PAD_LEFT) : null,
        'started_at' => '2026-10-05 08:00:00', 'completed_at' => '2026-12-28 08:00:00', 'completed_local_date' => '2026-12-28',
    ]);
}

/** @return array{0: User, 1: User, 2: Pet} a family whose chapter is over ($finished = the child has the certificate) */
function storyFamily(bool $finished = true, array $attributes = []): array
{
    Carbon::setTestNow(Carbon::parse('2026-10-05 08:00:00', 'UTC'));
    $parent = User::factory()->parent()->create(['timezone' => 'Europe/Ljubljana']);
    $child = User::factory()->child()->create(['parent_id' => $parent->id, 'name' => 'Maja']);
    $pet = disableHygieneEvents(Pet::factory()->labradorRetriever()->create(['user_id' => $child->id, 'arrival_age_months' => 2] + $attributes));
    Carbon::setTestNow(Carbon::parse(STORY_NOW, 'UTC'));
    if ($finished) {
        storyCertificate($pet, $child);
    }

    return [$parent, $child, $pet->fresh()];
}

function storyLastChapter(Pet $pet, User $child): void
{
    DB::table('pets')->where('id', $pet->id)->update(['chapter' => 3, 'chapter_started_at' => '2026-11-10 08:00:00']);
    storyCertificate($pet, $child, 3);
}

describe('when it opens', function () {
    it('is unavailable with the switch off and before the chapter is over', function () {
        [$parent, , $pet] = storyFamily();
        Sanctum::actingAs($parent, ['parent']);
        getJson("/api/parent/pets/{$pet->id}/story")->assertOk()->assertJsonPath('status', 'unavailable')->assertJsonPath('story', null);
        putJson("/api/parent/pets/{$pet->id}/story", ['path' => 'enough'])->assertStatus(422)->assertJsonPath('reason', 'not_available');

        storySwitch();
        getJson("/api/parent/pets/{$pet->id}/story")->assertJsonPath('status', 'available')->assertJsonPath('auto_open', false);

        [$other, , $running] = storyFamily(finished: false);
        Sanctum::actingAs($other, ['parent']);
        getJson("/api/parent/pets/{$running->id}/story")->assertJsonPath('status', 'not_finished');
        getJson("/api/parent/pets/{$pet->id}/story")->assertNotFound()->assertJsonPath('reason', 'pet_not_found');
    });

    it('waits for every child and never opens for a free or game-over pet', function () {
        storySwitch();
        [$parent, , $pet] = storyFamily();
        $sibling = User::factory()->child()->create(['parent_id' => $parent->id]);
        PetCaretaker::where('user_id', $sibling->id)->delete();
        PetCaretaker::forceCreate(['pet_id' => $pet->id, 'user_id' => $sibling->id, 'started_at' => '2026-12-01 08:00:00', 'requires_contract' => false]);
        $service = app(StoryService::class);
        expect($service->status($pet))->toBe('not_finished');

        [, , $free] = storyFamily(false, ['plan' => 'free', 'challenge_paid_at' => null, 'challenge_paid_source' => null]);
        expect($service->status($free))->toBe('not_challenge');

        [, , $over] = storyFamily();
        $over->forceFill(['is_game_over' => true, 'is_active' => false])->save();
        expect($service->status($over->fresh()))->toBe('game_over');
    });

    it('opens by itself once, only after the last chapter', function () {
        storySwitch();
        [$parent, $child, $pet] = storyFamily();
        storyLastChapter($pet, $child);
        Sanctum::actingAs($parent, ['parent']);

        $story = fn () => collect(getJson('/api/parent/dashboard')->assertOk()->json('family.pets'))->firstWhere('id', $pet->id)['story'];
        expect($story())->toMatchArray(['status' => 'available', 'auto_open' => true, 'path' => null]);
        postJson("/api/parent/pets/{$pet->id}/story/opened")->assertOk()->assertJsonPath('auto_open', false);
        expect($story()['auto_open'])->toBeFalse();
    });

    it('can be closed after a refunded chapter, which is not part of the story', function () {
        storySwitch();
        [, , $pet] = storyFamily();
        $pet->forceFill(['chapter' => 2, 'chapter_started_at' => '2026-12-28 09:00:00', 'chapter_revoked_at' => '2026-12-29 09:00:00'])->save();
        $service = app(StoryService::class);

        expect($service->status($pet->fresh()))->toBe('available')
            ->and(array_column($service->story($pet->fresh())['chapters'], 'chapter'))->toBe([1]);
    });
});

describe('what it shows', function () {
    it('sums up walks, days and certificates; the child sees no other child and no failed chapter', function () {
        storySwitch();
        [$parent, $child, $pet] = storyFamily();
        $sibling = User::factory()->child()->create(['parent_id' => $parent->id, 'name' => 'Luka']);
        PetCaretaker::where('user_id', $sibling->id)->delete();
        PetCaretaker::forceCreate(['pet_id' => $pet->id, 'user_id' => $sibling->id, 'started_at' => '2026-10-05 08:00:00', 'requires_contract' => false]);
        storyCertificate($pet, $sibling, passed: false);
        foreach (['2026-10-06' => true, '2026-10-07' => false, '2026-10-08' => true] as $date => $achieved) {
            PetDailyWalk::create(['pet_id' => $pet->id, 'local_date' => $date, 'steps' => 10, 'goal' => 10, 'achieved' => $achieved, 'birth_day' => false]);
        }

        Sanctum::actingAs($parent, ['parent']);
        $story = getJson("/api/parent/pets/{$pet->id}/story")->assertOk()->json('story');
        expect($story['walks'])->toBe(2)
            ->and($story['games'])->toBeNull()
            ->and($story['days'])->toBe(87)
            ->and($story['children_count'])->toBe(2)
            ->and($story['in_memories'])->toBeFalse()
            ->and(array_column($story['chapters'][0]['certificates'], 'child_nickname'))->toBe(['Maja']);

        Sanctum::actingAs($sibling, ['child']);
        $mine = getJson('/api/child/stories')->assertOk();
        expect($mine->json('stories.0.chapters'))->toBe([['chapter' => 1, 'weeks_total' => 12, 'certificates' => []]])
            ->and($mine->getContent())->not->toContain('care_score', 'low_score', 'Maja');
    });
});

describe('the four paths', function () {
    it('paths 1 and 3 stop the reminders, path 2 keeps them; all three can be changed', function () {
        storySwitch();
        config(['push.enabled' => true]);
        [$parent, , $pet] = storyFamily();
        Sanctum::actingAs($parent, ['parent']);
        $push = fn (PushType $type): ?string => app(NotificationService::class)->escalation($pet->fresh(), $type)?->suppressed_reason;

        foreach (['real_pet' => true, 'keep_practising' => false, 'enough' => true] as $path => $stopped) {
            putJson("/api/parent/pets/{$pet->id}/story", ['path' => $path])->assertOk()->assertJsonPath('path', $path)->assertJsonPath('status', 'available');
            expect(app(StoryService::class)->remindersStopped($pet->fresh()))->toBe($stopped)
                ->and($push(PushType::SoftWarning) === 'story_ended')->toBe($stopped)
                ->and($push(PushType::ChallengeCompleted))->not->toBe('story_ended')
                ->and($pet->fresh()->is_active)->toBeTrue();
        }
    });

    it('a reminder already held is dropped when the parent chose meanwhile', function () {
        storySwitch();
        [, , $pet] = storyFamily();
        $row = PushNotification::create(['idempotency_key' => (string) str()->uuid(), 'pet_id' => $pet->id, 'type' => PushType::SoftWarning, 'metric' => 'hunger', 'recipients' => [], 'status' => PushNotification::STATUS_QUEUED]);
        $pet->forceFill(['story_path' => StoryPath::Enough, 'story_path_at' => now()])->save();
        app(NotificationService::class)->deliver($row->id, app(ExpoPushClient::class));

        expect($row->fresh()->suppressed_reason)->toBe('story_ended');
    });

    it('any path ends the wish for the next chapter', function () {
        storySwitch();
        DB::table('app_settings')->updateOrInsert(['key' => AppSettingsService::CHAPTERS_KEY], ['value' => json_encode(['mode' => 'everyone', 'test_parent_ids' => []]), 'created_at' => now(), 'updated_at' => now()]);
        Cache::flush();
        [$parent, $child, $pet] = storyFamily();
        $pet->forceFill(['chapter_wish_at' => now(), 'chapter_wish_child_id' => $child->id, 'chapter_reminder_next_at' => now()->subDay()])->save();
        $wishes = app(ChapterWishService::class);
        expect($wishes->childCard($pet->fresh())['status'])->toBe('wished');

        app(StoryService::class)->choose($pet, $parent, StoryPath::KeepPractising, false);
        expect($wishes->childCard($pet->fresh())['status'])->toBe('none')
            ->and($pet->fresh()->chapter_wish_at)->toBeNull()
            ->and(app(ChapterService::class)->offerStatus($pet->fresh()))->toBe('available'); // still theirs to buy
    });

    it('path 4 needs a confirmation, moves the pet to the memories for good and deletes nothing', function () {
        storySwitch();
        [$parent, $child, $pet] = storyFamily();
        Event::fake([PetUpdated::class]);
        Sanctum::actingAs($parent, ['parent']);
        putJson("/api/parent/pets/{$pet->id}/story", ['path' => 'finished'])->assertStatus(422)->assertJsonPath('reason', 'confirmation_required');
        expect($pet->fresh()->is_active)->toBeTrue();

        putJson("/api/parent/pets/{$pet->id}/story", ['path' => 'finished', 'confirmed' => true])
            ->assertOk()->assertJsonPath('status', 'finished')->assertJsonPath('path', 'finished')->assertJsonPath('story.in_memories', true);
        Event::assertDispatched(PetUpdated::class);
        expect($pet->fresh()->is_active)->toBeFalse()->and($pet->fresh()->is_game_over)->toBeFalse()
            ->and(ChallengeCertificate::where('pet_id', $pet->id)->count())->toBe(1)
            ->and(app(ChapterService::class)->offerStatus($pet->fresh(), ignoreSwitch: true))->toBe('story_finished');

        // Again = no change; another path = refused.
        putJson("/api/parent/pets/{$pet->id}/story", ['path' => 'finished'])->assertOk();
        putJson("/api/parent/pets/{$pet->id}/story", ['path' => 'enough'])->assertStatus(409)->assertJsonPath('reason', 'story_finished');

        // The memories stay readable with the switch off, for the parent and the child.
        storySwitch(FeatureMode::Off);
        getJson("/api/parent/pets/{$pet->id}/story")->assertJsonPath('status', 'finished')->assertJsonPath('story.pet.id', $pet->id);
        Sanctum::actingAs($child, ['child']);
        getJson('/api/child/stories')->assertOk()->assertJsonCount(1, 'stories')->assertJsonPath('stories.0.in_memories', true);
        getJson('/api/child/pet')->assertOk()->assertJsonPath('lock.reason', 'inactive')
            ->assertJsonPath('story', ['available' => false, 'in_memories' => true, 'memories_count' => 1, 'reminders_off' => true]);
        postJson('/api/child/pet/feed')->assertStatus(423);
        // After a restart the app keeps the child signed in: the session still names the pet.
        getJson('/api/user')->assertOk()->assertJsonPath('pet.id', $pet->id)->assertJsonPath('pet.in_memories', true);
    });

    it('the database refuses to bring a finished pet back', function () {
        storySwitch();
        [$parent, , $pet] = storyFamily();
        app(StoryService::class)->choose($pet, $parent, StoryPath::Finished, true);

        expect(fn () => DB::transaction(fn () => DB::table('pets')->where('id', $pet->id)->update(['is_active' => true])))->toThrow(QueryException::class);
    });

    it('a child can start with a new pet and keeps the memories', function () {
        storySwitch();
        [$parent, $child, $pet] = storyFamily();
        Sanctum::actingAs($parent, ['parent']);
        postJson("/api/parent/children/{$child->id}/new-pet", [])->assertStatus(409);
        app(StoryService::class)->choose($pet, $parent, StoryPath::Finished, true);
        postJson("/api/parent/children/{$child->id}/new-pet", [])->assertSuccessful();

        expect($child->fresh()->currentPet()->id)->not->toBe($pet->id);
        Sanctum::actingAs($child->fresh(), ['child']);
        getJson('/api/child/pet')->assertOk()->assertJsonPath('story.in_memories', false)->assertJsonPath('story.memories_count', 1);
        getJson('/api/child/stories')->assertJsonCount(1, 'stories')->assertJsonPath('stories.0.pet.id', $pet->id);
    });

    it('warns about a paid chapter that cannot be started any more', function () {
        storySwitch();
        [$parent, , $pet] = storyFamily();
        $event = PurchaseEvent::forceCreate(['event_id' => 'e-1', 'type' => 'NON_RENEWING_PURCHASE', 'payload' => []]);
        foreach ([2, 3] as $chapter) {
            ChapterCredit::create(['family_id' => $pet->family_id, 'purchase_event_id' => $event->id, 'product_id' => 'petprep_chapters_2_3', 'chapter' => $chapter, 'transaction_id' => 't-1', 'purchased_at' => now()]);
        }
        Sanctum::actingAs($parent, ['parent']);
        getJson("/api/parent/pets/{$pet->id}/story")->assertJsonPath('unstarted_chapters', [2, 3]);
        app(StoryService::class)->choose($pet, $parent, StoryPath::Finished, true);
        expect(ChapterCredit::where('family_id', $pet->family_id)->available()->count())->toBe(2);
    });

    it('only a parent chooses', function () {
        storySwitch();
        [, $child, $pet] = storyFamily();
        Sanctum::actingAs($child, ['child']);
        putJson("/api/parent/pets/{$pet->id}/story", ['path' => 'finished', 'confirmed' => true])->assertForbidden();
        expect($pet->fresh()->is_active)->toBeTrue();
    });
});

it('a child who joined later brings the reminders back', function () {
    storySwitch();
    [$parent, , $pet] = storyFamily();
    app(StoryService::class)->choose($pet, $parent, StoryPath::Enough, false);
    $sibling = User::factory()->child()->create(['parent_id' => $parent->id]);
    PetCaretaker::where('user_id', $sibling->id)->delete();
    PetCaretaker::forceCreate(['pet_id' => $pet->id, 'user_id' => $sibling->id, 'started_at' => now(), 'requires_contract' => false]);

    expect(app(StoryService::class)->remindersStopped($pet->fresh()))->toBeFalse();
});

it('switching the feature off brings the reminders of paths 1 and 3 back, not those of a finished story', function () {
    storySwitch();
    [$parent, , $pet] = storyFamily();
    app(StoryService::class)->choose($pet, $parent, StoryPath::Enough, false);
    expect(app(StoryService::class)->remindersStopped($pet->fresh()))->toBeTrue();
    storySwitch(FeatureMode::Off);
    expect(app(StoryService::class)->remindersStopped($pet->fresh()))->toBeFalse();

    storySwitch();
    app(StoryService::class)->choose($pet->fresh(), $parent, StoryPath::Finished, true);
    storySwitch(FeatureMode::Off);
    expect(app(StoryService::class)->remindersStopped($pet->fresh()))->toBeTrue();
});

it('shows the pet the child joined last when none is active', function () {
    storySwitch();
    [$parent, $child, $pet] = storyFamily();
    $sibling = User::factory()->child()->create(['parent_id' => $parent->id]);
    $older = Pet::factory()->create(['family_id' => $pet->family_id, 'user_id' => $sibling->id, 'is_active' => true]);
    PetCaretaker::where('pet_id', $older->id)->delete();
    // The sibling's pet has the lower id than this child's own pet.
    DB::table('pets')->where('id', $older->id)->update(['id' => 1]);
    app(StoryService::class)->choose($pet, $parent, StoryPath::Finished, true);
    expect($child->fresh()->currentPet()->id)->toBe($pet->id);
    PetCaretaker::forceCreate(['pet_id' => 1, 'user_id' => $child->id, 'requires_contract' => false]);
    Pet::findOrFail(1)->forceFill(['is_active' => false, 'is_game_over' => true])->save();

    expect($child->fresh()->currentPet()->id)->toBe(1);
});

it('the database refuses a choice time without a path', function () {
    [, , $pet] = storyFamily();
    expect(fn () => DB::transaction(fn () => DB::table('pets')->where('id', $pet->id)->update(['story_path_at' => now()])))->toThrow(QueryException::class);
});

it('is part of the parent account export', function () {
    storySwitch();
    [$parent, , $pet] = storyFamily();
    app(StoryService::class)->choose($pet, $parent, StoryPath::RealPet, false);

    expect(json_encode(app(AccountExportService::class)->exportFor($parent->fresh())))->toContain('"story_path":"real_pet"');
});
