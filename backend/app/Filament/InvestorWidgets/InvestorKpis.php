<?php

namespace App\Filament\InvestorWidgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Headline numbers of the investor page (real families only). */
class InvestorKpis extends StatsOverviewWidget
{
    use UsesInvestorRange;

    protected static ?int $sort = 0;

    protected static ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    protected function getColumns(): int
    {
        return 4;
    }

    /** @return list<Stat> */
    protected function getStats(): array
    {
        $t = $this->metrics()->totals();
        $engagement = $this->metrics()->weeklyEngagement($this->weeks());
        $n = fn (int|float|null $v): string => $v === null ? '—' : number_format((float) $v, is_float($v) && floor($v) != $v ? 1 : 0, ',', '.');

        return [
            Stat::make(__('admin.investor.kpi.families'), $n($t['families']))
                ->description(__('admin.investor.kpi.families_desc', ['new' => $t['families_30d'], 'countries' => $t['countries']]))
                ->descriptionIcon('heroicon-m-home')
                ->chart($engagement['new_families'])
                ->color('primary'),
            Stat::make(__('admin.investor.kpi.children'), $n($t['children']))
                ->description(__('admin.investor.kpi.children_desc', ['parents' => $t['parents']]))
                ->descriptionIcon('heroicon-m-face-smile')
                ->color('info'),
            Stat::make(__('admin.investor.kpi.pets'), $n($t['pets']))
                ->description(__('admin.investor.kpi.pets_desc', ['active' => $t['pets_active'], 'dogs' => $t['dogs'], 'cats' => $t['cats']]))
                ->descriptionIcon('heroicon-m-heart')
                ->color('success'),
            Stat::make(__('admin.investor.kpi.active_families'), $n($t['active_families_7d']))
                ->description(__('admin.investor.kpi.active_families_desc', ['month' => $t['active_families_30d']]))
                ->descriptionIcon('heroicon-m-bolt')
                ->chart($engagement['active_families'])
                ->color('success'),
            Stat::make(__('admin.investor.kpi.dau_mau'), $n($t['dau_avg_30d']).' / '.$n($t['mau']))
                ->description(__('admin.investor.kpi.dau_mau_desc', ['today' => $t['dau'], 'wau' => $t['wau'], 'stickiness' => $t['stickiness'] === null ? '—' : $n($t['stickiness']).' %']))
                ->descriptionIcon('heroicon-m-user-group')
                ->chart($engagement['active_children'])
                ->color('info'),
            Stat::make(__('admin.investor.kpi.care'), $n($t['care_total']))
                ->description(__('admin.investor.kpi.care_desc', ['month' => $n($t['care_30d'])]))
                ->descriptionIcon('heroicon-m-hand-raised')
                ->chart($engagement['care_actions'])
                ->color('warning'),
            Stat::make(__('admin.investor.kpi.paid'), $n($t['paid_live']))
                ->description(__('admin.investor.kpi.paid_desc', ['sandbox' => $t['paid_sandbox']]))
                ->descriptionIcon('heroicon-m-credit-card')
                ->color('warning'),
            Stat::make(__('admin.investor.kpi.certificates'), $n($t['certificates']))
                ->description(__('admin.investor.kpi.certificates_desc', ['reports' => $t['reports']]))
                ->descriptionIcon('heroicon-m-academic-cap')
                ->color('primary'),
        ];
    }
}
