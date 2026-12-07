<?php

namespace App\Filament\Pages;

use App\Filament\InvestorWidgets;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\ToggleButtons;
use Filament\Forms\Form;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;

/**
 * Investor statistics (David 2026-12-07): growth, engagement, retention,
 * countries and breeds — only real families (Family::counted(): no family
 * marked internal / test, no family with a superadmin). Numbers come from
 * App\Services\Admin\InvestorMetrics; widgets live outside
 * App\Filament\Widgets so they don't appear on the operations dashboard.
 */
class InvestorStats extends BaseDashboard
{
    use HasFiltersForm;

    protected static string $routePath = 'investor-stats';

    protected static ?string $navigationIcon = 'heroicon-o-presentation-chart-line';

    protected static ?int $navigationSort = -1;

    /** @var list<int> */
    public const WEEKS = [12, 26, 52];

    public static function getNavigationLabel(): string
    {
        return __('admin.investor.title');
    }

    public function getTitle(): string
    {
        return __('admin.investor.title');
    }

    public function getSubheading(): ?string
    {
        return __('admin.investor.subheading');
    }

    public function filtersForm(Form $form): Form
    {
        return $form->schema([
            Section::make()->schema([
                ToggleButtons::make('weeks')
                    ->label(__('admin.investor.range'))
                    ->options(collect(self::WEEKS)->mapWithKeys(fn (int $w): array => [(string) $w => __('admin.investor.weeks', ['count' => $w])])->all())
                    ->default('12')
                    ->inline()
                    ->grouped(),
            ]),
        ]);
    }

    /** Also registered as Livewire components in AdminPanelProvider (lazy loading). */
    public const WIDGETS = [
        InvestorWidgets\InvestorKpis::class,
        InvestorWidgets\InvestorGrowthChart::class,
        InvestorWidgets\InvestorEngagementChart::class,
        InvestorWidgets\InvestorRetention::class,
        InvestorWidgets\InvestorCountries::class,
        InvestorWidgets\InvestorBreedsChart::class,
    ];

    public function getWidgets(): array
    {
        return self::WIDGETS;
    }

    public function getColumns(): int|string|array
    {
        return ['default' => 1, 'lg' => 2];
    }
}
