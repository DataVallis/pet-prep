<?php

namespace App\Filament\InvestorWidgets;

use Filament\Widgets\ChartWidget;

/** Cumulative families, children and pets at the end of each week. */
class InvestorGrowthChart extends ChartWidget
{
    use UsesInvestorRange;

    protected static ?int $sort = 1;

    protected static ?string $pollingInterval = null;

    protected static ?string $maxHeight = '300px';

    public function getHeading(): string
    {
        return __('admin.investor.growth.heading');
    }

    public function getDescription(): ?string
    {
        return __('admin.investor.growth.description');
    }

    protected function getType(): string
    {
        return 'line';
    }

    /** @return array<string, mixed> */
    protected function getData(): array
    {
        $g = $this->metrics()->cumulativeGrowth($this->weeks());
        $line = fn (string $label, array $data, string $color, bool $fill = false): array => [
            'label' => $label, 'data' => $data, 'borderColor' => $color,
            'backgroundColor' => $color.'26', 'fill' => $fill, 'tension' => 0.3,
        ];

        return [
            'datasets' => [
                $line(__('admin.investor.series.families'), $g['families'], '#3b82f6', true),
                $line(__('admin.investor.series.children'), $g['children'], '#eab308'),
                $line(__('admin.investor.series.pets'), $g['pets'], '#10b981'),
            ],
            'labels' => array_map(fn (string $w): string => self::weekLabel($w), $g['weeks']),
        ];
    }

    /** @return array<string, mixed> */
    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['display' => true, 'position' => 'bottom']],
            'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
            'interaction' => ['mode' => 'index', 'intersect' => false],
        ];
    }
}
