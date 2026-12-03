<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\UsesAnalytics;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

/** Page views and visitors per day: same unit (count), one axis. */
class TrafficChart extends ChartWidget
{
    use UsesAnalytics;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = ['md' => 2, 'xl' => 2];

    protected ?string $maxHeight = '300px';

    protected ?string $pollingInterval = null;

    public function getHeading(): string
    {
        return __('Traffic');
    }

    public function getDescription(): ?string
    {
        return __('Page views and visitors per day');
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $data = $this->analytics();
        $views = $data->series('views');

        return [
            'labels' => array_map(self::dayLabel(...), array_keys($views)),
            'datasets' => [
                ChartStyle::line(__('Page views'), array_values($views), ChartStyle::BLUE, fill: true),
                ChartStyle::line(__('Visitors'), array_values($data->series('visitors')), ChartStyle::ORANGE),
            ],
        ];
    }

    protected function getOptions(): RawJs
    {
        return ChartStyle::lineOptions();
    }
}
