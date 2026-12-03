<?php

namespace App\Filament\Widgets;

use App\Support\AnalyticsData;

class TrafficSources extends RankedList
{
    protected static ?int $sort = 6;

    public function getHeading(): string
    {
        return __('Traffic sources');
    }

    public function getColumnLabel(): string
    {
        return __('Views');
    }

    protected function rows(AnalyticsData $data): array
    {
        return $data->referrers();
    }
}
