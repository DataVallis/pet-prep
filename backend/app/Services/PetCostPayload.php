<?php

namespace App\Services;

use App\Models\Pet;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * M6-N01 (PRODUCT_SPEC §14.1): the parent's running cost counter — what a real dog of this size
 * would have cost at least since the pet arrived. Parent dashboard only (never in the child
 * state), dogs only, an estimate with a source (config/pet_costs.php), no effect on the Care
 * Score. Null while the pet is unborn, for a cat and for a breed without a size.
 */
final class PetCostPayload
{
    /** Average days in a month (365.25 / 12). */
    private const DAYS_PER_MONTH = 30.4375;

    private function __construct(
        private readonly int $days,
        private readonly int $soFar,
        private readonly int $setup,
        private readonly int $monthly,
        private readonly int $yearly,
        private readonly bool $minimumOfLarge,
    ) {}

    public static function for(Pet $pet, ?CarbonInterface $now = null): ?self
    {
        $size = $pet->isDog() ? self::sizeOf($pet->breed_type->value) : null;
        if ($size === null || $pet->isUnborn() || $pet->born_at === null) {
            return null;
        }

        $now = CarbonImmutable::instance($now ?? now())->utc();
        // A finished chapter stops the counter with it.
        $end = $pet->chapterEndAt();
        $until = $end !== null && $end->lessThan($now) ? $end : $now;
        $days = max(0, (int) floor(CarbonImmutable::instance($pet->born_at)->utc()->diffInDays($until, false)));

        /** @var array{setup: int, monthly: int} $gbp */
        $gbp = config('pet_costs.amounts.'.$size);
        $eur = fn (float $amount): int => (int) round($amount / (float) config('pet_costs.gbp_per_eur'));

        return new self(
            days: $days,
            soFar: $eur($gbp['setup'] + $gbp['monthly'] * $days / self::DAYS_PER_MONTH),
            setup: $eur($gbp['setup']),
            monthly: $eur($gbp['monthly']),
            yearly: $eur($gbp['monthly'] * 12),
            minimumOfLarge: $size === 'giant',
        );
    }

    /** small | medium | large | giant; null = a breed without a size (a cat, or a missing entry). */
    public static function sizeOf(string $breed): ?string
    {
        /** @var array<string, list<string>> $sizes */
        $sizes = config('pet_costs.sizes');
        foreach ($sizes as $size => $breeds) {
            if (in_array($breed, $breeds, true)) {
                return $size;
            }
        }

        return null;
    }

    /**
     * @return array{currency: 'EUR', days: int, so_far: int, setup: int, monthly: int, yearly: int, minimum_of_large: bool, source: string, source_url: string}
     */
    public function toArray(): array
    {
        return [
            // Whole euros, converted at a fixed rate — the app shows them with »~« and »at least«.
            'currency' => 'EUR',
            // Full days since the pet arrived (a finished chapter stops the count).
            'days' => $this->days,
            // The start-up costs + the monthly costs of these days.
            'so_far' => $this->soFar,
            'setup' => $this->setup,
            'monthly' => $this->monthly,
            // 12 months, without the start-up costs.
            'yearly' => $this->yearly,
            // A giant dog: the source has no figure, the large one is a floor.
            'minimum_of_large' => $this->minimumOfLarge,
            'source' => (string) config('pet_costs.source'),
            'source_url' => (string) config('pet_costs.source_url'),
        ];
    }
}
