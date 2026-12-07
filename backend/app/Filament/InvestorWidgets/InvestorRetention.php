<?php

namespace App\Filament\InvestorWidgets;

use App\Services\Admin\InvestorMetrics;
use Filament\Widgets\Widget;

/** Sign-up cohorts × week-N retention (heat-coloured table). */
class InvestorRetention extends Widget
{
    use UsesInvestorRange;

    protected static ?int $sort = 3;

    protected static string $view = 'filament.investor.retention';

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        return [
            'cohorts' => $this->metrics()->retentionCohorts($this->weeks()),
            'retentionWeeks' => InvestorMetrics::RETENTION_WEEKS,
        ];
    }
}
