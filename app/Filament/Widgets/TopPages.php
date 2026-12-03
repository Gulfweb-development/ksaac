<?php

namespace App\Filament\Widgets;

use App\Support\AnalyticsData;

class TopPages extends RankedList
{
    protected static ?int $sort = 4;

    public function getHeading(): string
    {
        return __('Top pages');
    }

    public function getColumnLabel(): string
    {
        return __('Views');
    }

    protected function rows(AnalyticsData $data): array
    {
        return $data->topPages();
    }
}
