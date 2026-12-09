<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\UsesAnalytics;
use App\Support\AnalyticsData;
use App\Support\GoogleAnalytics;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;
use Throwable;

/** Google Analytics 4 headline figures for the dashboard filter; shown only once a property ID and key are saved. */
class GoogleAnalyticsOverview extends StatsOverviewWidget
{
    use UsesAnalytics { canView as shieldCanView; }

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected ?string $pollingInterval = null;

    protected static bool $isLazy = true;

    public static function canView(): bool
    {
        return GoogleAnalytics::fromSettings() !== null && static::shieldCanView();
    }

    protected function getHeading(): ?string
    {
        return __('Google Analytics');
    }

    protected function getStats(): array
    {
        $range = $this->analytics();

        try {
            ['current' => $now, 'previous' => $before] = GoogleAnalytics::fromSettings()->totals($range->site, $range->from, $range->to);
        } catch (Throwable $e) {
            report($e);

            return [Stat::make(__('Google Analytics'), __('Unavailable'))
                ->description(__('Could not read Google Analytics. Check the property ID, the key and the service account access in Settings → Analytics.'))
                ->color('danger')
                ->icon(Heroicon::OutlinedExclamationTriangle)];
        }

        $days = $range->days();
        $stat = function (string $label, string $metric, Heroicon $icon, ?callable $format = null) use ($now, $before, $days) {
            $change = AnalyticsData::change($now[$metric], $before[$metric]);

            return Stat::make($label, $format ? $format($now[$metric]) : Number::format($now[$metric]))
                ->icon($icon)
                ->description($change === null
                    ? __('No data for the previous :count days', ['count' => $days])
                    : __(':change vs previous :count days', ['change' => ($change > 0 ? '+' : '').Number::format($change, 1).'%', 'count' => $days]))
                ->descriptionIcon($change === null ? null : ($change >= 0 ? Heroicon::ArrowTrendingUp : Heroicon::ArrowTrendingDown))
                ->color($change === null ? 'gray' : ($change >= 0 ? 'success' : 'danger'));
        };

        return [
            $stat(__('Users'), 'activeUsers', Heroicon::OutlinedUsers),
            $stat(__('Sessions'), 'sessions', Heroicon::OutlinedCursorArrowRays),
            $stat(__('Views'), 'screenPageViews', Heroicon::OutlinedEye),
            $stat(__('Avg. session'), 'averageSessionDuration', Heroicon::OutlinedClock, fn (float $s) => sprintf('%d:%02d', intdiv((int) $s, 60), (int) $s % 60)),
        ];
    }
}
