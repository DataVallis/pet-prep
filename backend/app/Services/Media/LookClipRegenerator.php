<?php

namespace App\Services\Media;

use App\Enums\AiSpendPurpose;
use App\Jobs\SubmitPetStateVideo;
use App\Models\AppSettingChange;
use App\Models\PetLook;
use App\Models\PetMedia;
use App\Models\User;
use App\Services\FalAiService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;

/**
 * One clip of a shared look again (David 2026-12-24: »samo ta video naredim znova«) — before
 * this only the whole look could be remade. An explicit superadmin action: one fal generation,
 * made from the look's stored images; every pet of the look keeps its old clip until the new
 * one is stored (PetMediaService::fanOutReady links it).
 */
class LookClipRegenerator
{
    public const QUEUED = 'queued';

    public const NOT_AVAILABLE = 'not_available';

    public const AI_OFF = 'ai_off';

    public const BUDGET = 'budget';

    /** app_setting_changes key of the audit row. */
    public const AUDIT_KEY = 'media_regenerate_look_clip';

    public function __construct(
        private readonly PetMediaService $media,
        private readonly MediaEntitlementService $entitlements,
        private readonly FrozenClipRegenerator $costs,
        private readonly AiSpendGuard $guard,
        private readonly FalAiService $fal,
    ) {}

    /**
     * Clips that can be remade now: stored or failed (also »needs review«), shown by an active
     * pet, not left to another clip (frugal clips) and not switched off.
     *
     * @return Collection<int, PetMedia>
     */
    public function clipsOf(PetLook $look): Collection
    {
        $kinds = [PetMedia::KIND_VIDEO];
        if ($this->entitlements->stateMediaEnabled(fresh: true)) {
            $kinds[] = PetMedia::KIND_TRANSITION;
            if ($this->entitlements->phaseClipsEnabled(fresh: true)) {
                $kinds[] = PetMedia::KIND_PHASE;
            }
        }

        return PetMedia::query()->where('pet_look_id', $look->id)->whereNull('pet_id')
            ->whereIn('kind', $kinds)
            ->whereIn('status', [PetMedia::STATUS_READY, PetMedia::STATUS_FAILED])
            ->whereNull('frugal_source')
            ->whereIn('id', PetMedia::query()->select('look_media_id')->whereNotNull('look_media_id')
                ->whereHas('pet', fn ($q) => $q->where('is_active', true)))
            ->orderBy('life_stage')->orderBy('kind')->orderBy('state')
            ->get();
    }

    public function costOf(PetMedia $clip): float
    {
        return $this->costs->costOf($clip);
    }

    /** @return self::QUEUED|self::NOT_AVAILABLE|self::AI_OFF|self::BUDGET */
    public function regenerate(PetLook $look, int $clipId, ?User $actor): string
    {
        $clip = $this->clipsOf($look)->firstWhere('id', $clipId);

        if ($clip === null) {
            return self::NOT_AVAILABLE;
        }

        if (! $this->fal->isEnabled() || FalGateway::balanceExhaustedAt() !== null) {
            return self::AI_OFF;
        }

        $cost = $this->costOf($clip);

        if ($this->guard->refusalFor($cost, AiSpendPurpose::StateVideo) !== null) {
            return self::BUDGET;
        }

        // Conditional reset: a second click / another worker finds the row already queued.
        if (! $this->media->resetForNewGeneration($clip, bump: true)) {
            return self::NOT_AVAILABLE;
        }

        AppSettingChange::create([
            'key' => self::AUDIT_KEY,
            'user_id' => $actor?->id,
            'old' => null,
            'new' => ['pet_media_id' => $clip->id, 'look' => $look->id, 'clip' => "{$clip->kind}:{$clip->state}", 'stage' => $clip->life_stage, 'estimated_usd' => $cost],
        ]);
        SubmitPetStateVideo::dispatch($clip->id);
        Log::info('LookClipRegenerator: one look clip re-queued', ['pet_media_id' => $clip->id, 'pet_look_id' => $look->id, 'estimated_usd' => $cost]);

        return self::QUEUED;
    }
}
