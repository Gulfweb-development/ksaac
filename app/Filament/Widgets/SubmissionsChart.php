<?php

namespace App\Filament\Widgets;

use App\Enums\Site;
use App\Filament\Widgets\Concerns\UsesAnalytics;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

/** Journal submissions received in the period, by where they are now. Hidden when only KSAAC is selected. */
class SubmissionsChart extends ChartWidget
{
    use UsesAnalytics;

    protected static ?int $sort = 8;

    protected ?string $maxHeight = '280px';

    protected ?string $pollingInterval = null;

    public function getHeading(): string
    {
        return __('Journal submissions');
    }

    public function getDescription(): ?string
    {
        return __('Received in this period, by status');
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        if (($this->pageFilters['site'] ?? null) === Site::Ksaac->value) {
            return ['labels' => [], 'datasets' => []];
        }

        $rows = $this->analytics()->submissionsByStatus();

        return [
            'labels' => array_keys($rows),
            'datasets' => [ChartStyle::bars(__('Submissions'), array_values($rows), ChartStyle::BLUE)],
        ];
    }

    protected function getOptions(): RawJs
    {
        return ChartStyle::barOptions(horizontal: true);
    }
}
