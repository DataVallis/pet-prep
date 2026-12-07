<?php

namespace App\Filament\InvestorWidgets;

use App\Enums\BreedType;
use App\Enums\Species;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Str;

/** Pets per breed (top 12, rest grouped), dogs amber, cats purple. */
class InvestorBreedsChart extends ChartWidget
{
    use UsesInvestorRange;

    protected static ?int $sort = 5;

    protected static ?string $pollingInterval = null;

    protected static ?string $maxHeight = '320px';

    public function getHeading(): string
    {
        return __('admin.investor.breeds.heading');
    }

    public function getDescription(): ?string
    {
        return __('admin.investor.breeds.description');
    }

    protected function getType(): string
    {
        return 'bar';
    }

    /** @return array<string, mixed> */
    protected function getData(): array
    {
        $breeds = $this->metrics()->breeds();
        $top = array_slice($breeds, 0, 12, true);
        $rest = array_sum(array_slice($breeds, 12));
        $labels = array_map(fn (string $b): string => Str::headline($b), array_keys($top));
        $colors = array_map(fn (string $b): string => BreedType::tryFrom($b)?->species() === Species::Cat ? '#a855f7' : '#f59e0b', array_keys($top));
        $data = array_values($top);
        if ($rest > 0) {
            $labels[] = __('admin.investor.breeds.other');
            $colors[] = '#94a3b8';
            $data[] = $rest;
        }

        return [
            'datasets' => [['label' => __('admin.investor.series.pets'), 'data' => $data, 'backgroundColor' => $colors, 'borderRadius' => 3]],
            'labels' => $labels,
        ];
    }

    /** @return array<string, mixed> */
    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',
            'plugins' => ['legend' => ['display' => false]],
            'scales' => ['x' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
        ];
    }
}
