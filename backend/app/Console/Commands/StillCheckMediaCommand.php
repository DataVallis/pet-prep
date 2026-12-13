<?php

namespace App\Console\Commands;

use App\Enums\AiSpendPurpose;
use App\Models\AppSettingChange;
use App\Models\ItemMedia;
use App\Models\PetMediaQualityCheck;
use App\Services\AppSettingsService;
use App\Services\Media\AiSpendGuard;
use App\Services\Media\ItemMediaService;
use App\Services\Media\StillQualityService;
use Illuminate\Console\Command;

/**
 * AI still check of images that are ALREADY stored (David 2026-11-04) — the check every new key /
 * pose / item image now gets before a video is made from it (StillQualityService). Only files
 * whose stored generation was never checked are selected, so a run never pays for the same file
 * twice and a repeated run finds nothing new.
 *
 *   (default) / --items   READY item key images (few rows). Scheduled daily (self-limiting: after
 *                         the first run only files made with the check off are left). A fail in
 *                         stills mode enforce regenerates the key image (new seed; ≤ max_still_retries
 *                         per chain) and its clip follows — since 2026-11-19 the failed key image
 *                         is HIDDEN at once (`flagged_at`, ItemMedia::isShown(); its pets get one
 *                         PetUpdated) and the item reads »Na poti …« until the new one passes.
 *   --pets                READY pet key / pose images (own media + shared look rows). NEVER
 *                         scheduled (cost): verdicts are only recorded (fail = `shadow_failed`, shown;
 *                         /admin → Pet → AI media → Regenerate / »Approve anyway«).
 *   --include-errors      M5-T18b (QA PR #1749 M1): ALSO the selected stills whose AI check
 *                         errored (the ~2026-12-02 vision-model outage, `ai_status = error`, $0) and
 *                         never got a verdict — each once (trigger `error_recheck`). Never
 *                         scheduled: dry run first, the real run only after David's OK.
 *   --dry-run             count + estimated cost only — no paid call, nothing written.
 *   --limit=N             at most N files this run.
 * QA #736 M2: the estimate also prices the worst case of the regenerations (every checked item key
 * image fails: a new key image + its clip each), and one run starts at most
 * `media.quality_check.max_recheck_regenerations` (10) — after that it stops checking items; the
 * rest stay unchecked and the next run takes them.
 */
class StillCheckMediaCommand extends Command
{
    protected $signature = 'media:still-check
        {--items : READY item key images (the default when neither --items nor --pets is given)}
        {--pets : READY pet key / pose images (manual only — cost)}
        {--include-errors : Also stills whose AI check errored (outage) and never got a verdict — once each (manual, after David\'s OK)}
        {--dry-run : Count and estimated cost only, no paid call, nothing written}
        {--limit=0 : At most this many files (0 = all)}';

    protected $description = 'AI still check of stored key / pose / item images that were never checked; item key images that fail are regenerated (enforce)';

    public function handle(StillQualityService $stills, AiSpendGuard $guard, AppSettingsService $settings, ItemMediaService $itemMedia): int
    {
        $pets = (bool) $this->option('pets');
        $items = (bool) $this->option('items') || ! $pets;
        $dryRun = (bool) $this->option('dry-run');
        $limit = max(0, (int) $this->option('limit'));
        $mode = $settings->qualityStillsMode(fresh: true);

        if (! $dryRun && $mode === AppSettingsService::QUALITY_OFF) {
            $this->info('The still check is switched off (/admin → Feature switches) — nothing checked.');

            return self::SUCCESS;
        }

        $errors = (bool) $this->option('include-errors');
        $itemQuery = $items ? $stills->uncheckedItemImages() : null;
        $petQuery = $pets ? $stills->uncheckedPetStills() : null;
        $erroredItemQuery = $items && $errors ? $stills->erroredItemImages() : null;
        $erroredPetQuery = $pets && $errors ? $stills->erroredPetStills() : null;
        $erroredItemCount = $erroredItemQuery?->count() ?? 0;
        $erroredPetCount = $erroredPetQuery?->count() ?? 0;
        $itemCount = ($itemQuery?->count() ?? 0) + $erroredItemCount;
        $petCount = ($petQuery?->count() ?? 0) + $erroredPetCount;
        $total = $limit > 0 ? min($limit, $itemCount + $petCount) : $itemCount + $petCount;
        $perCheck = $stills->costUsd();
        $estimate = round($total * $perCheck, 4);
        $unavailable = $stills->unavailable();
        $regenCap = max(0, (int) config('media.quality_check.max_recheck_regenerations', 10));
        $itemsToCheck = $limit > 0 ? min($limit, $itemCount) : $itemCount;
        $regenerations = $mode === AppSettingsService::QUALITY_ENFORCE ? min($itemsToCheck, $regenCap) : 0;
        $perRegeneration = $itemMedia->keyImageRegenerationCostUsd();

        $this->line(sprintf('Unchecked stored stills: %d item key image(s), %d pet key / pose image(s)%s. To check now: %d × ≈ $%.4f = ≈ $%.4f (production AI budget; left today $%.2f of $%.2f). Still check mode: %s.',
            $itemCount, $petCount, $pets ? '' : ' (pets not selected — --pets)', $total, $perCheck, $estimate,
            max(0, $guard->dailyCapUsd() - $guard->spentTodayUsd()), $guard->dailyCapUsd(), $mode));
        if ($errors) {
            $this->line(sprintf('Of these, with an AI check that errored (outage, re-checked once each): %d item key image(s), %d pet key / pose image(s).', $erroredItemCount, $erroredPetCount));
        }
        $this->line(sprintf('Regenerations if they fail (enforce, at most %d per run): up to %d × ≈ $%.2f (new key image + its clips — worst case the bowls: eating + drinking) = ≈ $%.2f — worst case of this run ≈ $%.2f.',
            $regenCap, $regenerations, $perRegeneration, $regenerations * $perRegeneration, $estimate + $regenerations * $perRegeneration));

        if ($dryRun || $total === 0) {
            if ($dryRun) {
                $this->info('Dry run: nothing checked, nothing written, $0.');
            }

            return self::SUCCESS;
        }

        if ($unavailable !== null) {
            $this->warn("The vision check cannot run now ({$unavailable}) — nothing checked; the next run tries again.");

            return self::SUCCESS;
        }

        if ($guard->refusalFor($estimate, AiSpendPurpose::QualityCheck) !== null) {
            $this->warn('The estimate does not fit today\'s budget: files after the budget is used up wait for the next run.');
        }

        $done = 0;
        $regenerated = 0;
        $outcomes = [];
        $cost = 0.0;
        $failedIds = [];
        $rows = [];

        $passes = [
            [$itemQuery, PetMediaQualityCheck::TRIGGER_COMMAND],
            [$erroredItemQuery, PetMediaQualityCheck::TRIGGER_ERROR_RECHECK],
            [$petQuery, PetMediaQualityCheck::TRIGGER_COMMAND],
            [$erroredPetQuery, PetMediaQualityCheck::TRIGGER_ERROR_RECHECK],
        ];
        foreach ($passes as [$query, $trigger]) {
            if ($query === null) {
                continue;
            }
            foreach ($query->when($limit > 0, fn ($q) => $q->limit(max(1, $limit - $done)))->get() as $row) {
                if ($limit > 0 && $done >= $limit) {
                    break 2;
                }
                if ($row instanceof ItemMedia && $regenerated >= $regenCap) {
                    $this->warn("Regeneration cap of this run reached ({$regenCap}) — the remaining item key images stay unchecked for the next run.");

                    break;
                }
                $result = $row instanceof ItemMedia ? $stills->recheckItem($row, $trigger) : $stills->recheckPet($row, $trigger);
                if ($result['outcome'] === 'waiting') {
                    $this->warn('Out of AI budget — the remaining files wait for the next run.');

                    break 2;
                }
                $done++;
                $cost += $result['cost_usd'];
                $outcomes[$result['outcome']] = ($outcomes[$result['outcome']] ?? 0) + 1;
                $regenerated += $result['outcome'] === 'regenerating' ? 1 : 0;
                $label = $row instanceof ItemMedia ? "item #{$row->id} {$row->design} ({$row->scope})" : "pet_media #{$row->id} {$row->kind} {$row->state}";
                if (in_array($result['outcome'], ['failed', 'regenerating'], true)) {
                    $failedIds[] = $label;
                }
                $rows[] = [$label, $result['outcome'], mb_strimwidth((string) $result['reason'], 0, 80, '…')];
            }
        }

        if ($rows !== []) {
            $this->table(['File', 'Outcome', 'Reason'], $rows);
        }
        $this->info(sprintf('Checked %d file(s) for ≈ $%.4f: %s.', $done, $cost, $outcomes === [] ? 'none' : collect($outcomes)->map(fn ($n, $k) => "{$k} {$n}")->implode(', ')));

        if ($done > 0) {
            AppSettingChange::create([
                'key' => StillQualityService::AUDIT_COMMAND,
                'user_id' => null,
                'old' => null,
                'new' => ['items' => $items, 'pets' => $pets, 'include_errors' => $errors, 'checked' => $done, 'outcomes' => $outcomes, 'cost_usd' => round($cost, 4), 'failed' => array_slice($failedIds, 0, 50)],
            ]);
        }

        return self::SUCCESS;
    }
}
