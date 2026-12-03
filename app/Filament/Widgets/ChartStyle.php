<?php

namespace App\Filament\Widgets;

use Filament\Support\RawJs;

/** One visual language for every dashboard chart: thin 2px lines, rounded bars, recessive grid, crosshair tooltips. */
final class ChartStyle
{
    // Categorical slots in fixed order (colour-blind validated set).
    public const BLUE = '#2a78d6';

    public const ORANGE = '#eb6834';

    public const AQUA = '#1baf7a';

    public static function line(string $label, array $data, string $color, bool $fill = false): array
    {
        return [
            'label' => $label,
            'data' => $data,
            'borderColor' => $color,
            'backgroundColor' => $fill ? $color.'1f' : $color,
            'fill' => $fill,
            'borderWidth' => 2,
            'tension' => 0.35,
            'pointRadius' => 0,
            'pointHoverRadius' => 5,
            'pointHoverBorderWidth' => 2,
            'pointHoverBorderColor' => '#ffffff',
            'pointHoverBackgroundColor' => $color,
        ];
    }

    public static function bars(string $label, array $data, string $color): array
    {
        return [
            'label' => $label,
            'data' => $data,
            'backgroundColor' => $color,
            'hoverBackgroundColor' => $color.'cc',
            'borderRadius' => 4,
            'borderSkipped' => 'start',
            'maxBarThickness' => 28,
        ];
    }

    private const COMMON = <<<'JS'
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
            legend: { position: 'top', align: 'end', labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 8, boxHeight: 8, padding: 16 } },
            tooltip: { padding: 10, cornerRadius: 8, usePointStyle: true, boxPadding: 4,
                callbacks: { label: (c) => ' ' + (c.dataset.label ? c.dataset.label + ': ' : '') + Number(c.parsed.y ?? c.parsed.x ?? c.parsed).toLocaleString() } },
        },
    JS;

    public static function lineOptions(): RawJs
    {
        return RawJs::make('{'.self::COMMON.<<<'JS'
            scales: {
                x: { grid: { display: false }, border: { display: false }, ticks: { maxTicksLimit: 8, maxRotation: 0 } },
                y: { beginAtZero: true, border: { display: false }, grid: { color: 'rgba(127,127,127,.12)' }, ticks: { maxTicksLimit: 5, precision: 0 } },
            },
        }
        JS);
    }

    public static function barOptions(bool $horizontal = false): RawJs
    {
        $value = $horizontal ? 'x' : 'y';
        $category = $horizontal ? 'y' : 'x';
        // Horizontal bars carry one named category per row: show every label. Date axes thin out.
        $categoryTicks = $horizontal ? '{ autoSkip: false }' : '{ maxTicksLimit: 10, maxRotation: 0 }';

        // Single-series bars: the heading names the series, so no legend box.
        $common = str_replace('legend: { position', 'legend: { display: false, position', self::COMMON);

        return RawJs::make('{'.$common.($horizontal ? "indexAxis: 'y'," : '').<<<JS
            scales: {
                {$category}: { grid: { display: false }, border: { display: false }, ticks: {$categoryTicks} },
                {$value}: { beginAtZero: true, border: { display: false }, grid: { color: 'rgba(127,127,127,.12)' }, ticks: { maxTicksLimit: 5, precision: 0 } },
            },
        }
        JS);
    }

    public static function doughnutOptions(): RawJs
    {
        return RawJs::make(<<<'JS'
        {
            maintainAspectRatio: false,
            cutout: '68%',
            plugins: {
                legend: { position: 'bottom', labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 8, boxHeight: 8, padding: 16 } },
                tooltip: { padding: 10, cornerRadius: 8, callbacks: { label: (c) => {
                    const total = c.dataset.data.reduce((a, b) => a + b, 0) || 1;
                    return ' ' + c.label + ': ' + c.parsed.toLocaleString() + ' (' + Math.round(c.parsed / total * 100) + '%)';
                } } },
            },
            scales: { x: { display: false }, y: { display: false } },
        }
        JS);
    }
}
