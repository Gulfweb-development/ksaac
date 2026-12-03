<?php

namespace App\Filament\Widgets;

use App\Support\AnalyticsData;

class TopDownloads extends RankedList
{
    protected static ?int $sort = 5;

    public function getHeading(): string
    {
        return __('Top downloads');
    }

    public function getColumnLabel(): string
    {
        return __('Downloads');
    }

    protected function rows(AnalyticsData $data): array
    {
        return $data->topDownloads();
    }
}
