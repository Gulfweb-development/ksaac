<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\UsesAnalytics;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

class DownloadsChart extends ChartWidget
{
    use UsesAnalytics;

    protected static ?int $sort = 7;

    protected int|string|array $columnSpan = ['md' => 2, 'xl' => 2];

    protected ?string $maxHeight = '280px';

    protected ?string $pollingInterval = null;

    public function getHeading(): string
    {
        return __('Downloads');
    }

    public function getDescription(): ?string
    {
        return __('Files downloaded per day');
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $series = $this->analytics()->series('downloads');

        return [
            'labels' => array_map(self::dayLabel(...), array_keys($series)),
            'datasets' => [ChartStyle::bars(__('Downloads'), array_values($series), ChartStyle::AQUA)],
        ];
    }

    protected function getOptions(): RawJs
    {
        return ChartStyle::barOptions();
    }
}
