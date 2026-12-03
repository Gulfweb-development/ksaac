<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\UsesAnalytics;
use App\Support\AnalyticsData;
use Filament\Widgets\Widget;

/** "Top N" list: label, count and a proportional bar. Subclasses pick the rows. */
abstract class RankedList extends Widget
{
    use UsesAnalytics;

    protected string $view = 'filament.widgets.ranked-list';

    abstract public function getHeading(): string;

    abstract public function getColumnLabel(): string;

    /** @return array<string, int> */
    abstract protected function rows(AnalyticsData $data): array;

    protected function getViewData(): array
    {
        $rows = $this->rows($this->analytics());

        return [
            'rows' => $rows,
            'max' => max([1, ...array_values($rows)]),
            'total' => max(1, array_sum($rows)),
        ];
    }
}
