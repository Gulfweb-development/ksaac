<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\UsesAnalytics;
use App\Support\AnalyticsData;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

/** Headline KPIs with sparkline and change vs the previous period. */
class AnalyticsOverview extends StatsOverviewWidget
{
    use UsesAnalytics;

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $now = $this->analytics();
        $before = $now->previous();

        $views = $now->series('views');
        $visitors = $now->series('visitors');
        $downloads = $now->series('downloads');

        $perVisit = fn (AnalyticsData $d) => ($v = $d->total('visitors')) ? $d->total('views') / $v : 0;

        return [
            $this->stat(__('Visitors'), $now->total('visitors'), $before->total('visitors'), $visitors, Heroicon::OutlinedUsers),
            $this->stat(__('Page views'), $now->total('views'), $before->total('views'), $views, Heroicon::OutlinedEye),
            $this->stat(__('Downloads'), $now->total('downloads'), $before->total('downloads'), $downloads, Heroicon::OutlinedArrowDownTray),
            $this->stat(__('Pages per visit'), $perVisit($now), $perVisit($before), null, Heroicon::OutlinedDocumentDuplicate, decimals: 1),
        ];
    }

    /** @param array<string, int>|null $series */
    private function stat(string $label, int|float $value, int|float $previous, ?array $series, Heroicon $icon, int $decimals = 0): Stat
    {
        $change = AnalyticsData::change($value, $previous);
        $days = $this->analytics()->days();

        return Stat::make($label, Number::format($value, $decimals))
            ->icon($icon)
            ->chart($series ? array_values($series) : null)
            ->chartColor('gray')
            ->description($change === null
                ? __('No data for the previous :count days', ['count' => $days])
                : __(':change vs previous :count days', ['change' => ($change > 0 ? '+' : '').Number::format($change, 1).'%', 'count' => $days]))
            ->descriptionIcon(match (true) {
                $change === null => null,
                $change >= 0 => Heroicon::ArrowTrendingUp,
                default => Heroicon::ArrowTrendingDown,
            })
            ->color(match (true) {
                $change === null => 'gray',
                $change >= 0 => 'success',
                default => 'danger',
            });
    }
}
