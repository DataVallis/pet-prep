<?php

namespace App\Filament\Support;

use App\Models\AiSpendLedger;
use App\Models\ItemMedia;
use App\Models\Pet;
use App\Models\PetLook;
use App\Services\Media\AiSpendGuard;
use Illuminate\Database\Eloquent\Builder;

/**
 * Numbers for the overview at the top of /admin → Item media (David 2026-12-08:
 * »koliko jih je, koliko pasem pokritih, celotni strošek, povprečna generacija«).
 *
 * Item media = every AI file of the »Želje« items (catalogue pictures, key images,
 * clips, the bowls' drinking clips) for every look and own-media pet. Works on any
 * item_media query, so the overview follows the table's filters and search.
 */
final class ItemMediaStats
{
    /** Item keys in the order the overview lists them. */
    public const ITEMS = ['bed', 'bowls', 'toy_1', 'toy_2', 'collar', 'treats'];

    /**
     * @param  Builder<ItemMedia>  $query
     * @return array{
     *     total: int,
     *     kinds: array<string, int>,
     *     items: array<string, int>,
     *     designs: int,
     *     ready: int,
     *     in_flight: int,
     *     failed: int,
     *     given_up: int,
     *     needs_review: int,
     *     breeds: int,
     *     looks: int,
     *     pets: int,
     *     cost_usd: float,
     *     cost_month_usd: float,
     *     cost_per_ready_usd: float|null,
     *     avg_generation: float|null,
     *     max_generation: int,
     *     regenerated: int,
     * }
     */
    public static function for(Builder $query): array
    {
        $base = fn (): Builder => (clone $query)->reorder();

        $total = $base()->count();
        $byStatus = $base()->toBase()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status')->map(fn ($n): int => (int) $n);
        $kinds = $base()->toBase()->selectRaw('kind, count(*) as n')->groupBy('kind')->pluck('n', 'kind')->map(fn ($n): int => (int) $n)->all();
        $items = $base()->toBase()->selectRaw('item_key, count(*) as n')->groupBy('item_key')->pluck('n', 'item_key')->map(fn ($n): int => (int) $n)->all();
        $ready = $byStatus[ItemMedia::STATUS_READY] ?? 0;

        $lookIds = $base()->whereNotNull('pet_look_id')->distinct()->pluck('pet_look_id');
        $petIds = $base()->where('scope', ItemMedia::SCOPE_PET)->whereNotNull('pet_id')->distinct()->pluck('pet_id');
        $breeds = PetLook::query()->whereIn('id', $lookIds)->toBase()->distinct()->pluck('breed_type')
            ->merge(Pet::query()->whereIn('id', $petIds)->toBase()->distinct()->pluck('breed_type'))
            ->filter()->unique()->count();

        $cost = (float) $base()->sum('cost_usd');
        $guard = app(AiSpendGuard::class);
        $monthStart = now($guard->timezone())->startOfMonth()->utc();
        $costMonth = (float) AiSpendLedger::query()->counted()
            ->whereIn('item_media_id', $base()->select('id'))
            ->where('created_at', '>=', $monthStart)
            ->sum('cost_usd');

        $avgGeneration = $total > 0 ? (float) $base()->avg('generation') : null;

        return [
            'total' => $total,
            'kinds' => $kinds,
            'items' => $items,
            'designs' => $base()->distinct()->count('design'),
            'ready' => $ready,
            'in_flight' => ($byStatus[ItemMedia::STATUS_PENDING] ?? 0) + ($byStatus[ItemMedia::STATUS_RUNNING] ?? 0),
            'failed' => $byStatus[ItemMedia::STATUS_FAILED] ?? 0,
            'given_up' => $base()->where('status', ItemMedia::STATUS_FAILED)->whereNotNull('exhausted_at')->count(),
            // Same as ItemMedia::needsReview(): a failed check whose candidate waits for »Approve anyway« / Regenerate.
            'needs_review' => $base()->where('status', ItemMedia::STATUS_FAILED)->where('error_reason', 'quality_failed')
                ->whereNotNull('candidate_path')->count(),
            'breeds' => $breeds,
            'looks' => $lookIds->count(),
            'pets' => $petIds->count(),
            'cost_usd' => round($cost, 2),
            'cost_month_usd' => round($costMonth, 2),
            'cost_per_ready_usd' => $ready > 0 ? round($cost / $ready, 2) : null,
            'avg_generation' => $avgGeneration !== null ? round($avgGeneration, 2) : null,
            'max_generation' => (int) $base()->max('generation'),
            'regenerated' => $base()->where('generation', '>', 1)->count(),
        ];
    }
}
