<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\UsesAnalytics;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

class DevicesChart extends ChartWidget
{
    use UsesAnalytics;

    protected static ?int $sort = 3;

    protected ?string $maxHeight = '300px';

    protected ?string $pollingInterval = null;

    public function getHeading(): string
    {
        return __('Devices');
    }

    public function getDescription(): ?string
    {
        return __('Share of page views');
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $devices = $this->analytics()->devices();

        return [
            'labels' => array_map(fn ($d) => __(ucfirst($d)), array_keys($devices)),
            'datasets' => [[
                'data' => array_values($devices),
                'backgroundColor' => [ChartStyle::BLUE, ChartStyle::ORANGE, ChartStyle::AQUA],
                'borderColor' => 'rgba(255,255,255,0)',
                'spacing' => 2,
                'borderRadius' => 4,
                'hoverOffset' => 6,
            ]],
        ];
    }

    protected function getOptions(): RawJs
    {
        return ChartStyle::doughnutOptions();
    }
}
