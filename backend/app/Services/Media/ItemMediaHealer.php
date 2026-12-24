<?php

namespace App\Services\Media;

use App\Enums\AiCallFailure;
use App\Enums\AiSpendPurpose;
use App\Jobs\GenerateItemMedia;
use App\Models\ItemMedia;
use App\Models\ItemMediaHealRound;
use App\Models\PetMedia;
use App\Services\FalAiService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Given-up »Želje« content heals itself later (David 2026-12-24, replaces »ne naslednji dan ne
 * poskusi ponovno« of 2026-11-19): AI results are random, so what failed three times in a row
 * usually works on another day — nobody regenerates ~140 breeds by hand.
 *
 * A key image / clip whose automatic recovery gave up gets a fresh chain `heal_after_hours` later
 * (one round per entry, then it stays on its fallback until a new picture or the admin). A clip
 * that failed its check gets a new KEY IMAGE first (the clip follows its store) because a new clip
 * from the same start frame tends to repeat the fault — unless the other bowls clip of that image
 * is fine or a superadmin approved the image. Inside a round a clip never remakes the key image and
 * provider and check retries share one budget (ItemMediaService::hasTriesLeft()), so a working
 * picture is never lost and the reserved worst case is the real maximum. Only content an active owner's pet waits for now;
 * the worst case of every round counts against `heal_daily_usd`.
 */
class ItemMediaHealer
{
    /** Advisory lock of the daily cap: parallel runs never pass it together. */
    private const LOCK = 20261225;

    public function __construct(
        private readonly ItemMediaService $items,
        private readonly FalAiService $fal,
        private readonly MediaProfiles $profiles,
        private readonly AiSpendGuard $guard,
    ) {}

    /** @return list<int> hours to wait before each round */
    public static function delays(): array
    {
        return array_values(array_map('intval', (array) config('media.item_media.heal_after_hours', [])));
    }

    public static function dailyCapUsd(): float
    {
        return max(0.0, (float) config('media.item_media.heal_daily_usd', 0));
    }

    /**
     * Start every round that is due and fits the cap (oldest give-up first).
     *
     * @return array{started: int, waiting: int} `waiting` = due, but no money left today
     */
    public function run(bool $dryRun = false): array
    {
        $result = ['started' => 0, 'waiting' => 0];
        $delays = self::delays();
        if ($delays === [] || self::dailyCapUsd() <= 0 || ! $this->items->enabled() || ! $this->fal->isEnabled()) {
            return $result;
        }

        $planned = 0.0;
        $seen = [];
        ItemMedia::query()->where('status', ItemMedia::STATUS_FAILED)->where('kind', '!=', ItemMedia::KIND_PICTURE)
            ->where('exhausted_at', '<=', now()->subHours(min($delays)))
            ->orderBy('exhausted_at')->orderBy('id')->get()
            ->each(function (ItemMedia $row) use (&$result, &$planned, &$seen, $dryRun): void {
                $image = $row->isClip() ? $this->items->keyImageOf($row) : $row;
                if ($image === null || isset($seen[$image->id]) || ! $this->due($row, $image) || ! $this->items->givenUpForAnOwner($row)) {
                    return;
                }
                $seen[$image->id] = true;

                $target = $this->targetOf($row, $image);
                $cost = $this->worstCaseUsd($target);
                $started = $dryRun ? $this->affordable($cost, $planned) : $this->start($row, $image, $target, $cost);
                if ($started === null) {
                    return; // changed meanwhile
                }
                $planned += $started && $dryRun ? $cost : 0.0;
                $result[$started ? 'started' : 'waiting']++;
            });

        return $result;
    }

    /** The next round's wait is over, counted from the later of the give-up and the last round. */
    private function due(ItemMedia $row, ItemMedia $image): bool
    {
        if ($row->isClip() && in_array($image->status, [ItemMedia::STATUS_PENDING, ItemMedia::STATUS_RUNNING], true)) {
            return false; // a round is already making its key image
        }

        $rounds = $this->roundsOf($image);
        $delay = self::delays()[$rounds->count()] ?? null;
        $last = $rounds->max('created_at');
        $since = $last !== null && $last->gt($row->exhausted_at) ? $last : $row->exhausted_at;

        return $delay !== null && $since->lte(now()->subHours($delay));
    }

    /** @return Collection<int, ItemMediaHealRound> rounds of this content made from its current animal picture */
    private function roundsOf(ItemMedia $image): Collection
    {
        return ItemMediaHealRound::of($image)->get();
    }

    /** What the round makes first: the row itself, or the key image of a clip that failed its check. */
    private function targetOf(ItemMedia $row, ItemMedia $image): ItemMedia
    {
        if (! $row->isClip() || $row->error_reason !== AiCallFailure::QualityFailed->value || $image->quality === PetMedia::QUALITY_APPROVED) {
            return $row;
        }

        $otherClipFine = ItemMedia::query()->where('scope', $row->scope)->where('design', $row->design)
            ->where('pet_id', $row->pet_id)->where('pet_look_id', $row->pet_look_id)->where('life_stage', $row->life_stage)
            ->whereIn('kind', ItemMedia::CLIP_KINDS)->whereKeyNot($row->id)->where('source_path', $image->storage_path)->get()
            ->contains(fn (ItemMedia $clip): bool => $clip->isShown());

        return $otherClipFine ? $row : $image;
    }

    /** Every try of the round failing: the target, and for a key image the clips made from it, + their checks. */
    private function worstCaseUsd(ItemMedia $target): float
    {
        $clip = $this->items->clipsEnabled() ? $this->profiles->clipVideo('item')->estimatedCostUsd() : 0.0;
        $clips = in_array($target->item_key, ItemMedia::DRINK_ITEMS, true) ? 2 : 1;
        // A check whose paid call returned no verdict is repeated.
        $check = (1 + StillQualityService::VISION_ERROR_RETRIES) * ($this->profiles->vision()?->estimatedCostUsd() ?? 0.0);
        $once = $target->isClip()
            ? $clip + $check
            : ($this->profiles->itemImage()?->estimatedCostUsd() ?? 0.0) + $check + $clips * ($clip + $check);

        return round((1 + StillQualityService::maxRetries()) * $once, 4);
    }

    private function affordable(float $cost, float $planned = 0.0): bool
    {
        return $this->startedTodayUsd() + $planned + $cost <= self::dailyCapUsd() + 1e-9
            && $this->guard->refusalFor($planned + $cost, AiSpendPurpose::ItemMedia) === null;
    }

    /** Worst case of the rounds started this budget day. */
    public function startedTodayUsd(): float
    {
        $dayStart = CarbonImmutable::now((string) config('media.budget.timezone', 'UTC'))->startOfDay()->utc();

        return (float) ItemMediaHealRound::query()->where('created_at', '>=', $dayStart)->sum('estimated_cost_usd');
    }

    /** True = started, false = no money left today, null = the content changed meanwhile. */
    private function start(ItemMedia $row, ItemMedia $image, ItemMedia $target, float $cost): ?bool
    {
        $started = DB::transaction(function () use ($row, $image, $target, $cost): ?bool {
            DB::select('SELECT pg_advisory_xact_lock(?)', [self::LOCK]);

            $locked = ItemMedia::query()->whereKey([$row->id, $image->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $freshRow = $locked->get($row->id);
            $freshImage = $locked->get($image->id);
            if ($freshRow === null || $freshImage === null || ! $freshRow->isExhausted() || ! $this->due($freshRow, $freshImage)) {
                return null;
            }
            if (! $this->affordable($cost)) {
                return false;
            }

            ItemMediaHealRound::create([
                'key_image_id' => $image->id,
                'kind' => $row->kind,
                'source_path' => $freshImage->target_path,
                'estimated_cost_usd' => $cost,
            ]);
            $this->items->resetChain($target->is($row) ? $freshRow : $freshImage);

            return true;
        });

        if ($started === true) {
            Log::info('ItemMediaHealer: given-up item content gets a later round', ['item_media_id' => $row->id, 'remakes' => $target->id, 'worst_case_usd' => $cost]);
            GenerateItemMedia::dispatch($target->id);
        }

        return $started;
    }
}
