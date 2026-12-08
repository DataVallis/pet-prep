<?php

namespace App\Filament\Resources\ItemMediaResource\Widgets;

use App\Filament\Resources\ItemMediaResource;
use App\Filament\Resources\ItemMediaResource\Pages\ListItemMedia;
use App\Filament\Support\ItemMediaStats;
use App\Models\User;
use Filament\Widgets\Concerns\InteractsWithPageTable;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Overview at the top of /admin → Item media (David 2026-12-08): how many files, which
 * state, breeds / looks / pets covered, total AI cost and the average generation. Follows
 * the table's filters and search (InteractsWithPageTable). Superadmin only, like the list.
 */
class ItemMediaOverview extends StatsOverviewWidget
{
    use InteractsWithPageTable;

    protected static bool $isDiscovered = false;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $pollingInterval = null;

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isSuperadmin();
    }

    protected function getTablePage(): string
    {
        return ListItemMedia::class;
    }

    protected function getColumns(): int
    {
        return 3;
    }

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        $s = ItemMediaStats::for($this->getPageTableQuery());
        $t = fn (string $key, array $replace = []): string => (string) __('admin.item_media.overview.'.$key, $replace);
        $usd = fn (?float $v): string => $v === null ? '—' : '$'.number_format($v, 2);
        $join = fn (array $parts): string => implode(' · ', array_filter($parts));

        $kinds = [];
        foreach (array_keys(ItemMediaResource::KIND_LABELS) as $kind) {
            if (($n = $s['kinds'][$kind] ?? 0) > 0) {
                $kinds[] = $t('kind.'.$kind, ['n' => $n]);
            }
        }

        $items = [];
        foreach (ItemMediaStats::ITEMS as $item) {
            if (($n = $s['items'][$item] ?? 0) > 0) {
                $items[] = $t('item.'.$item).' '.$n;
            }
        }

        $readyPercent = $s['total'] > 0 ? (int) round($s['ready'] / $s['total'] * 100) : 0;
        $problems = $s['failed'] + $s['needs_review'];

        return [
            Stat::make($t('total'), (string) $s['total'])
                ->description($kinds !== [] ? $join($kinds) : $t('none'))
                ->icon('heroicon-o-photo'),
            Stat::make($t('ready'), $t('ready_value', ['n' => $s['ready'], 'percent' => $readyPercent]))
                ->description($join([
                    $t('in_flight', ['n' => $s['in_flight']]),
                    $t('failed', ['n' => $s['failed']]),
                    $t('given_up', ['n' => $s['given_up']]),
                    $t('needs_review', ['n' => $s['needs_review']]),
                ]))
                ->color($s['needs_review'] > 0 ? 'danger' : ($problems > 0 || $s['in_flight'] > 0 ? 'warning' : 'success'))
                ->icon('heroicon-o-check-circle'),
            Stat::make($t('breeds'), (string) $s['breeds'])
                ->description($t('breeds_desc', ['looks' => $s['looks'], 'pets' => $s['pets']]))
                ->icon('heroicon-o-sparkles'),
            Stat::make($t('designs'), (string) $s['designs'])
                ->description($items !== [] ? $join($items) : $t('none'))
                ->icon('heroicon-o-gift-top'),
            Stat::make($t('cost'), $usd($s['cost_usd']))
                ->description($t('cost_desc', ['month' => $usd($s['cost_month_usd']), 'per' => $usd($s['cost_per_ready_usd'])]))
                ->icon('heroicon-o-banknotes'),
            Stat::make($t('generation'), $s['avg_generation'] === null ? '—' : number_format($s['avg_generation'], 1))
                ->description($t('generation_desc', ['max' => $s['max_generation'], 'regenerated' => $s['regenerated']]))
                ->icon('heroicon-o-arrow-path'),
        ];
    }
}
