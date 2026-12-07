<?php

namespace App\Filament\InvestorWidgets;

use Filament\Widgets\ChartWidget;

/** Weekly active families / children (bars) and care actions (line, right axis). */
class InvestorEngagementChart extends ChartWidget
{
    use UsesInvestorRange;

    protected static ?int $sort = 2;

    protected static ?string $pollingInterval = null;

    protected static ?string $maxHeight = '300px';

    public function getHeading(): string
    {
        return __('admin.investor.engagement.heading');
    }

    public function getDescription(): ?string
    {
        return __('admin.investor.engagement.description');
    }

    protected function getType(): string
    {
        return 'bar';
    }

    /** @return array<string, mixed> */
    protected function getData(): array
    {
        $e = $this->metrics()->weeklyEngagement($this->weeks());

        return [
            'datasets' => [
                ['label' => __('admin.investor.series.active_families'), 'data' => $e['active_families'], 'backgroundColor' => '#3b82f6', 'borderRadius' => 3, 'yAxisID' => 'y'],
                ['label' => __('admin.investor.series.active_children'), 'data' => $e['active_children'], 'backgroundColor' => '#eab308', 'borderRadius' => 3, 'yAxisID' => 'y'],
                ['label' => __('admin.investor.series.care_actions'), 'data' => $e['care_actions'], 'type' => 'line', 'borderColor' => '#10b981', 'backgroundColor' => '#10b98126', 'tension' => 0.3, 'yAxisID' => 'y1'],
            ],
            'labels' => array_map(fn (string $w): string => self::weekLabel($w), $e['weeks']),
        ];
    }

    /** @return array<string, mixed> */
    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['display' => true, 'position' => 'bottom']],
            'scales' => [
                'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0], 'position' => 'left'],
                'y1' => ['beginAtZero' => true, 'ticks' => ['precision' => 0], 'position' => 'right', 'grid' => ['drawOnChartArea' => false]],
            ],
            'interaction' => ['mode' => 'index', 'intersect' => false],
        ];
    }
}
