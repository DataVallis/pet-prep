<?php

namespace App\Services;

use App\Enums\AppFeature;
use App\Enums\CareSessionKind;
use App\Enums\CareSessionStatus;
use App\Enums\CertificateOutcome;
use App\Enums\PetPlan;
use App\Enums\StoryPath;
use App\Events\PetUpdated;
use App\Exceptions\StoryException;
use App\Models\ChallengeCertificate;
use App\Models\ChapterCredit;
use App\Models\Family;
use App\Models\Pet;
use App\Models\PetCareSession;
use App\Models\PetCaretaker;
use App\Models\PetDailyWalk;
use App\Models\User;
use App\Services\Media\PetGrowthService;
use App\Services\Media\PetMediaService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * The closing screen »Vajina zgodba« (M6-C08, CHAPTERS_SPEC §4a, David 2026-12-26).
 *
 *  - Once a chapter is over for every child, the parent can open the pet's story (pictures per life
 *    stage, certificates, walks, time together — only what is already stored, no new AI media) and
 *    choose one of four paths (StoryPath). After the LAST chapter the screen opens by itself once.
 *  - »real_pet« / »enough« stop the reminders while the pet waits (remindersStopped()); a new
 *    chapter or a child who still has their challenge brings them back.
 *  - »finished« is final: the pet leaves the child's home screen for the memories and is never
 *    active again (DB check). Nothing is deleted: pictures, clips and certificates stay readable for
 *    the parent and the child, also after the switch goes off. A new pet can be started
 *    (PetRestartService).
 *  - Switch: AppFeature::StoryClosing (default off) gates the screen and the choice.
 *
 * Lock order: family row → pet row (as ChapterService::start()).
 */
class StoryService
{
    public function __construct(
        private readonly AppSettingsService $settings,
        private readonly ChapterService $chapters,
        private readonly ChallengeCertificateService $certificates,
        private readonly PetMediaService $media,
        private readonly PetGrowthService $growth,
    ) {}

    /**
     * Can the story of this pet be opened now?
     *
     * @return 'available'|'finished'|'not_finished'|'not_challenge'|'game_over'|'unavailable'
     */
    public function status(Pet $pet, ?CarbonInterface $now = null): string
    {
        if ($pet->isInMemories()) {
            return 'finished'; // the memories stay readable whatever the switch says
        }
        $family = $pet->relationLoaded('family') ? $pet->family : Family::find($pet->family_id);
        $now = CarbonImmutable::instance($now ?? now())->utc();

        return match (true) {
            ! $this->settings->appFeatureEnabled(AppFeature::StoryClosing, $family) => 'unavailable',
            $pet->plan !== PetPlan::Challenge || $pet->born_at === null => 'not_challenge',
            $pet->is_game_over || ! $pet->is_active => 'game_over',
            // A refund stopped the chapter: it never gets a certificate, the story can still be closed.
            $pet->chapter_revoked_at !== null, $this->chapters->chapterFinished($pet, $now) => 'available',
            default => 'not_finished',
        };
    }

    /**
     * `story` of a pet in the parent dashboard: whether the screen can be opened, whether it should
     * open by itself now (once, after the last chapter) and the chosen path.
     *
     * @return array{status: 'available'|'finished'|'not_finished'|'not_challenge'|'game_over'|'unavailable', auto_open: bool, path: 'real_pet'|'keep_practising'|'enough'|'finished'|null, path_at: string|null}
     */
    public function brief(Pet $pet, ?CarbonInterface $now = null): array
    {
        $status = $this->status($pet, $now);

        return [
            'status' => $status,
            'auto_open' => $status === 'available' && $pet->story_opened_at === null && $pet->story_path === null
                && $pet->chapterNumber() >= ChapterService::LAST_BUYABLE_CHAPTER && $pet->chapter_revoked_at === null,
            'path' => $pet->story_path?->value,
            'path_at' => $pet->story_path_at?->copy()->setTimezone($pet->effectiveTimezone())->toIso8601String(),
        ];
    }

    /**
     * `story` in the child state. The child never sees the paths, only the story and the memories.
     *
     * @return array{available: bool, in_memories: bool, memories_count: int, reminders_off: bool}
     */
    public function childBlock(Pet $pet, ?User $child, ?CarbonInterface $now = null): array
    {
        return [
            'available' => $this->status($pet, $now) === 'available',
            'in_memories' => $pet->isInMemories(),
            'memories_count' => $child === null ? 0 : $child->caredPets()->where('pets.story_path', StoryPath::Finished->value)->count(),
            'reminders_off' => $this->remindersStopped($pet, $now),
        ];
    }

    /**
     * Paths 1 and 3: no reminders while the pet waits. Not while a chapter runs for any child
     * (a sibling who joined later, a new chapter) — then the normal reminders are needed.
     */
    public function remindersStopped(Pet $pet, ?CarbonInterface $now = null): bool
    {
        if ($pet->story_path === null || ! $pet->story_path->stopsReminders()) {
            return false; // almost every pet: no query below
        }
        if ($pet->isInMemories()) {
            return true;
        }
        // Switched off: the parent can't change the path any more, so the reminders come back.
        $family = $pet->relationLoaded('family') ? $pet->family : Family::find($pet->family_id);

        return $this->settings->appFeatureEnabled(AppFeature::StoryClosing, $family) && $this->chapters->careFinished($pet, $now);
    }

    /**
     * The stories a child can open: the pets in their memories and, once its chapter is over, the
     * pet they care for now (newest first). Only the child's own certificates.
     *
     * @return list<array<string, mixed>>
     */
    public function storiesOf(User $child): array
    {
        return $child->caredPets()->orderByDesc('pets.is_active')->orderByDesc('pets.id')->get()
            ->filter(fn (Pet $pet): bool => in_array($this->status($pet), ['available', 'finished'], true))
            ->map(fn (Pet $pet): array => $this->story($pet, $child))
            ->values()->all();
    }

    /**
     * What the screen shows (§4a.2): stored pictures and numbers only. $child = the reader is a
     * child → only their own certificates. A finished chapter without a certificate is simply a
     * finished chapter; no score, no reason.
     *
     * @return array{pet: array{id: int, name: string|null, breed_type: string, species: 'dog'|'cat'}, in_memories: bool, finished_at: string|null, started_at: string|null, days: int, children_count: int, chapters: list<array{chapter: int, weeks_total: int, certificates: list<array{id: int, child_id: int|null, child_nickname: string|null, generated: bool, pdf_url: string|null}>}>, walks: int|null, games: int|null, growth: list<array{generation: int, life_stage: 'puppy'|'young'|'adult'|'senior'|null, age_months: int|null, taken_at: string|null, is_current: bool, image_url: string}>, media: array<string, mixed>, expires_at: string|null}
     */
    public function story(Pet $pet, ?User $child = null): array
    {
        $tz = $pet->effectiveTimezone();
        $expires = $this->media->urlExpiry();
        $until = $pet->isInMemories() ? $pet->story_path_at : now();
        $album = $this->growth->albumFor($pet, $expires);
        $rows = ChallengeCertificate::where('pet_id', $pet->id)
            ->where('outcome', CertificateOutcome::Certificate->value)
            ->when($child !== null, fn ($q) => $q->where('child_user_id', $child->id))
            ->with('child:id,name')->orderBy('chapter')->orderBy('id')->get()->groupBy('chapter');
        // A refunded chapter never ended — it is not part of the story.
        $last = $pet->chapter_revoked_at !== null ? $pet->chapterNumber() - 1 : $pet->chapterNumber();

        $chapters = [];
        for ($n = 1; $n <= $last; $n++) {
            $chapters[] = [
                'chapter' => $n,
                'weeks_total' => intdiv(ChapterService::CHAPTER_DAYS[$n], 7),
                'certificates' => $rows->get($n, collect())->map(fn (ChallengeCertificate $c): array => [
                    'id' => (int) $c->id,
                    'child_id' => $c->child_user_id !== null ? (int) $c->child_user_id : null,
                    'child_nickname' => $c->child?->name,
                    'generated' => $c->isGenerated(),
                    'pdf_url' => $this->certificates->signedPdfUrl($c, $expires),
                ])->values()->all(),
            ];
        }

        return [
            'pet' => [
                'id' => (int) $pet->id,
                'name' => $pet->name,
                'breed_type' => $pet->breed_type->value,
                'species' => $pet->speciesValue()->value,
            ],
            'in_memories' => $pet->isInMemories(),
            'finished_at' => $pet->isInMemories() ? $pet->story_path_at?->copy()->setTimezone($tz)->toIso8601String() : null,
            'started_at' => $pet->born_at?->copy()->setTimezone($tz)->toIso8601String(),
            // Local days together, the first one included.
            'days' => $pet->born_at === null ? 0 : (int) CarbonImmutable::parse($pet->localDate($pet->born_at))
                ->diffInDays(CarbonImmutable::parse($pet->localDate($until))) + 1,
            'children_count' => PetCaretaker::where('pet_id', $pet->id)->active()->count(),
            'chapters' => $chapters,
            // Dog: days on which the walk goal was reached; cat: finished wand games.
            'walks' => $pet->isDog() ? PetDailyWalk::where('pet_id', $pet->id)->where('achieved', true)->count() : null,
            'games' => $pet->isDog() ? null : PetCareSession::where('pet_id', $pet->id)
                ->where('kind', CareSessionKind::WandPlay->value)->where('status', CareSessionStatus::Completed->value)->count(),
            'growth' => $album->entries,
            'media' => $this->media->mediaFor($pet)->toArray(),
            'expires_at' => $expires->toIso8601String(),
        ];
    }

    /**
     * Chapters this family paid for and has not started, that come after this pet's chapter: with
     * the final path they can no longer be started with this pet (§4a.4 rule 5 — the credit stays).
     *
     * @return list<int>
     */
    public function unstartedChapters(Pet $pet): array
    {
        return ChapterCredit::where('family_id', $pet->family_id)->where('chapter', '>', $pet->chapterNumber())
            ->available()->distinct()->orderBy('chapter')->pluck('chapter')->map(fn ($n): int => (int) $n)->values()->all();
    }

    /** The screen opened by itself — it does not do that again (any parent of the family). */
    public function markOpened(Pet $pet): Pet
    {
        return DB::transaction(function () use ($pet): Pet {
            /** @var Pet $locked */
            $locked = Pet::whereKey($pet->id)->lockForUpdate()->firstOrFail();
            if ($locked->story_opened_at === null && $this->status($locked) === 'available') {
                $locked->forceFill(['story_opened_at' => now()])->saveQuietly();
            }

            return $locked;
        });
    }

    /**
     * The parent's choice. Paths 1–3 can be changed any time; `finished` needs $confirmed and is
     * final. The same choice again changes nothing.
     *
     * @throws StoryException story_finished (409), not_available / confirmation_required (422)
     */
    public function choose(Pet $pet, User $parent, StoryPath $path, bool $confirmed): Pet
    {
        // Warm the switch cache outside the row locks.
        $this->settings->storedAppFeatures();

        return DB::transaction(function () use ($pet, $parent, $path, $confirmed): Pet {
            Family::whereKey($pet->family_id)->lockForUpdate()->first(['id']);
            /** @var Pet $locked */
            $locked = Pet::whereKey($pet->id)->lockForUpdate()->firstOrFail();

            if ($locked->isInMemories()) {
                if ($path === StoryPath::Finished) {
                    return $locked;
                }
                throw new StoryException('story_finished', 'This story is finished; the pet stays in the memories.', 409);
            }
            if ($this->status($locked) !== 'available') {
                throw new StoryException('not_available', 'The story of this pet cannot be closed now.');
            }
            if ($locked->story_path === $path) {
                return $locked;
            }
            if ($path === StoryPath::Finished && ! $confirmed) {
                throw new StoryException('confirmation_required', 'Finishing the story is final and has to be confirmed.');
            }

            $locked->forceFill([
                'story_path' => $path,
                'story_path_at' => now(),
                'story_opened_at' => $locked->story_opened_at ?? now(),
                // §4a.4 rule 4: a choice ends the wish for the next chapter.
                'chapter_wish_at' => null,
                'chapter_wish_child_id' => null,
            ]);
            if ($path === StoryPath::Finished) {
                // Out of play for good: no decay, care, pushes or new media (every reader checks is_active).
                $locked->forceFill(['is_active' => false]);
            }
            $locked->save();

            Log::info('Story path chosen', ['pet_id' => $locked->id, 'path' => $path->value, 'parent_id' => $parent->id]);
            PetUpdated::afterCommit($locked, $path === StoryPath::Finished ? 'story_finished' : 'story_path_chosen');

            return $locked;
        });
    }
}
