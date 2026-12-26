<?php

namespace App\Services;

use App\Exceptions\ChapterException;
use App\Models\Pet;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * M6-C03 (CHAPTERS_SPEC §2a, David 2026-12-05 O1): the child's wish for the next chapter.
 *
 *  - The child sees a card (never a push) once the next chapter can be bought
 *    (ChapterService::offerStatus() = available — a finished chapter 1 of a challenge dog that
 *    arrived as a puppy, not game over / shelter, switch on): first 7 days after the chapter's
 *    end, then at most every 30 days. »Pošlji željo« = one open wish per pet (not counted in the
 *    three item wishes) + ONE parent push (held over quiet hours, never names the child);
 *    »Ne zdaj« hides the card for 30 days.
 *  - The parent's »Ne zdaj« on an open wish clears it and hides the child's card for 30 days;
 *    the third one turns the reminders off. The parent's switch »Opomniki za nova poglavja«
 *    (default on) turns every card and push off; switching it on again resets the count.
 *  - Starting the next chapter clears all of it (ChapterService::start()).
 *
 * Lock order: pet row only (no credits are touched here).
 */
class ChapterWishService
{
    /** M6-C07d: the child hears »Minilo je nekaj let …« if they open the app within this many days of the chapter-3 start. */
    public const TIME_SKIP_DAYS = 7;

    /** First card this long after the chapter's end. */
    public const FIRST_AFTER_DAYS = 7;

    /** Then at most once per this many days (child »Ne zdaj«, parent »Ne zdaj«). */
    public const REPEAT_DAYS = 30;

    /** The parent's »Ne zdaj« this many times → reminders off (the parent can turn them on again). */
    public const MAX_DECLINES = 3;

    public function __construct(private readonly ChapterService $chapters) {}

    /**
     * The child's card (GET /api/child/pet/chapter-wish). `status`: `ask` = show the card,
     * `wished` = the wish is open (»Starši so dobili tvojo željo«), `none` = nothing to show.
     * No price, ever (the child never sees prices).
     *
     * M6-C07d (CHAPTERS_SPEC §4.1): `time_skip` = `{started_at}` while a dog's chapter 3 »Starost«
     * began less than TIME_SKIP_DAYS ago (the app shows »Minilo je nekaj let …« once), else null.
     *
     * @return array{status: 'ask'|'wished'|'none', chapter: int|null, weeks_total: int|null, time_skip: array{started_at: string}|null}
     */
    public function childCard(Pet $pet, ?CarbonInterface $now = null): array
    {
        $now = CarbonImmutable::instance($now ?? now())->utc();
        $next = $pet->chapterNumber() + 1;
        $meta = [
            'chapter' => isset(ChapterService::CHAPTER_DAYS[$next]) ? $next : null,
            'weeks_total' => isset(ChapterService::CHAPTER_DAYS[$next]) ? intdiv(ChapterService::CHAPTER_DAYS[$next], 7) : null,
        ];

        return ['status' => $this->childStatus($pet, $now)] + $meta + ['time_skip' => $this->timeSkip($pet, $now)];
    }

    /** M6-C07d: the chapter-3 time skip the child has not been told about for long (null = none). */
    private function timeSkip(Pet $pet, CarbonImmutable $now): ?array
    {
        if ($pet->chapterNumber() !== 3 || ! $pet->isDog() || $pet->chapter_started_at === null || $pet->chapter_revoked_at !== null) {
            return null;
        }
        $started = CarbonImmutable::instance($pet->chapter_started_at)->utc();

        return $started->addDays(self::TIME_SKIP_DAYS)->greaterThan($now) ? ['started_at' => $started->toIso8601String()] : null;
    }

    /**
     * @return 'ask'|'wished'|'none'
     */
    public function childStatus(Pet $pet, CarbonImmutable $now): string
    {
        if ($this->chapters->offerStatus($pet, $now) !== 'available') {
            return 'none';
        }
        if ($pet->chapter_wish_at !== null) {
            return 'wished';
        }
        // M6-C08 (§4a.4 rule 4): the parent chose a path on the closing screen — no more wishes.
        if ($pet->chapter_reminders_off || $pet->story_path !== null) {
            return 'none';
        }
        $due = $this->dueAt($pet);

        return $due !== null && $due->lessThanOrEqualTo($now) ? 'ask' : 'none';
    }

    /** When the child's card may show (null = the chapter has no end yet). */
    public function dueAt(Pet $pet): ?CarbonImmutable
    {
        if ($pet->chapter_reminder_next_at !== null) {
            return CarbonImmutable::instance($pet->chapter_reminder_next_at)->utc();
        }
        $end = $pet->chapterEndAt();

        return $end?->addDays(self::FIRST_AFTER_DAYS);
    }

    /**
     * The child sends the wish (one tap). A repeat while the wish is open answers `already_sent`
     * without a second push.
     *
     * @return 'sent'|'already_sent'
     *
     * @throws ChapterException not_available (422) — the card is not showing
     */
    public function send(Pet $pet, User $child, ?CarbonInterface $now = null): string
    {
        $now = CarbonImmutable::instance($now ?? now())->utc();

        return DB::transaction(function () use ($pet, $child, $now): string {
            /** @var Pet $locked */
            $locked = Pet::whereKey($pet->id)->lockForUpdate()->firstOrFail();
            $status = $this->childStatus($locked, $now);
            if ($status === 'wished') {
                return 'already_sent';
            }
            if ($status !== 'ask') {
                throw new ChapterException('not_available', 'There is no chapter wish to send right now.');
            }

            $locked->forceFill([
                'chapter_wish_at' => $now,
                'chapter_wish_child_id' => $child->id,
            ])->saveQuietly();

            Log::info('Chapter wish sent', ['pet_id' => $locked->id, 'chapter' => $locked->chapterNumber() + 1]);

            app(NotificationService::class)->chapterWish($locked);

            return 'sent';
        });
    }

    /** The child's »Ne zdaj«: the card hides for 30 days (no-op when the card is not showing). */
    public function dismiss(Pet $pet, ?CarbonInterface $now = null): void
    {
        $now = CarbonImmutable::instance($now ?? now())->utc();

        DB::transaction(function () use ($pet, $now): void {
            /** @var Pet $locked */
            $locked = Pet::whereKey($pet->id)->lockForUpdate()->firstOrFail();
            if ($this->childStatus($locked, $now) !== 'ask') {
                return;
            }
            $locked->forceFill(['chapter_reminder_next_at' => $now->addDays(self::REPEAT_DAYS)])->saveQuietly();
        });
    }

    /**
     * The parent's »Ne zdaj« on the child's open wish: clears it, hides the child's card for 30
     * days; the third time turns the reminders off. Without an open wish nothing changes.
     */
    public function decline(Pet $pet, ?CarbonInterface $now = null): Pet
    {
        $now = CarbonImmutable::instance($now ?? now())->utc();

        return DB::transaction(function () use ($pet, $now): Pet {
            /** @var Pet $locked */
            $locked = Pet::whereKey($pet->id)->lockForUpdate()->firstOrFail();
            if ($locked->chapter_wish_at === null) {
                return $locked;
            }
            $declines = (int) $locked->chapter_reminder_declines + 1;
            $locked->forceFill([
                'chapter_wish_at' => null,
                'chapter_wish_child_id' => null,
                'chapter_reminder_next_at' => $now->addDays(self::REPEAT_DAYS),
                'chapter_reminder_declines' => $declines,
                'chapter_reminders_off' => $declines >= self::MAX_DECLINES ? true : $locked->chapter_reminders_off,
            ])->saveQuietly();

            return $locked;
        });
    }

    /**
     * The parent's switch »Opomniki za nova poglavja«. Off: no card, no push (an open wish stays
     * visible to the parent). On again: the »Ne zdaj« count starts over.
     */
    public function setReminders(Pet $pet, bool $enabled): Pet
    {
        return DB::transaction(function () use ($pet, $enabled): Pet {
            /** @var Pet $locked */
            $locked = Pet::whereKey($pet->id)->lockForUpdate()->firstOrFail();
            $locked->forceFill($enabled
                ? ['chapter_reminders_off' => false, 'chapter_reminder_declines' => 0]
                : ['chapter_reminders_off' => true])->saveQuietly();

            return $locked;
        });
    }
}
