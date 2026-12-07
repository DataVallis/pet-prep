<?php

namespace App\Filament\InvestorWidgets;

use App\Support\FamilyLocation;
use Filament\Widgets\Widget;

/** Families, children, pets and active families per country (from the family time zone). */
class InvestorCountries extends Widget
{
    use UsesInvestorRange;

    protected static ?int $sort = 4;

    protected static string $view = 'filament.investor.countries';

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $rows = $this->metrics()->countries();
        $total = max(1, array_sum(array_column($rows, 'families')));

        return [
            'rows' => array_map(fn (array $r): array => $r + [
                'label' => trim(FamilyLocation::flag($r['code']).' '.FamilyLocation::countryName($r['code'])),
                'share' => round($r['families'] / $total * 100),
            ], $rows),
        ];
    }
}
