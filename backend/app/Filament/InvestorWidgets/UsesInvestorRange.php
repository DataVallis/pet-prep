<?php

namespace App\Filament\InvestorWidgets;

use App\Filament\Pages\InvestorStats;
use App\Services\Admin\InvestorMetrics;
use Carbon\CarbonImmutable;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/** Range (weeks) picked on the investor page + the shared metrics service. */
trait UsesInvestorRange
{
    use InteractsWithPageFilters;

    protected function weeks(): int
    {
        $weeks = (int) ($this->filters['weeks'] ?? 12);

        return in_array($weeks, InvestorStats::WEEKS, true) ? $weeks : 12;
    }

    protected function metrics(): InvestorMetrics
    {
        return app(InvestorMetrics::class);
    }

    /** »1. 12.« for a Monday `Y-m-d`. */
    protected static function weekLabel(string $date): string
    {
        return CarbonImmutable::createFromFormat('Y-m-d', $date, InvestorMetrics::TIMEZONE)->format('j. n.');
    }
}
