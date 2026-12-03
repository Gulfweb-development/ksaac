<?php

namespace App\Filament\Widgets\Concerns;

use App\Support\AnalyticsData;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Carbon\CarbonImmutable;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/** Dashboard filters (site + period) → AnalyticsData, plus Shield permission per widget. */
trait UsesAnalytics
{
    use HasWidgetShield, InteractsWithPageFilters;

    protected function analytics(): AnalyticsData
    {
        return AnalyticsData::fromFilters($this->pageFilters);
    }

    /** Short axis label for a Y-m-d date. */
    protected static function dayLabel(string $date): string
    {
        return CarbonImmutable::parse($date)->translatedFormat('j M');
    }
}
