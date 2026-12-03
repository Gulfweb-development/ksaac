<?php

namespace App\Filament\Pages;

use App\Enums\Site;
use App\Settings\AnalyticsSettings;
use App\Support\AnalyticsData;
use App\Support\AnalyticsReport;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

/** Analytics dashboard: one site + period filter drives every widget. */
class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    public function getColumns(): int|array
    {
        return ['md' => 2, 'xl' => 3];
    }

    public function getSubheading(): string|Htmlable|null
    {
        return app(AnalyticsSettings::class)->demo_mode
            ? new HtmlString('<span style="display:inline-flex;align-items:center;gap:.4rem;padding:.15rem .6rem;border-radius:999px;background:rgb(245 158 11 / .12);color:rgb(180 83 9);font-size:.8rem;font-weight:600">● '.e(__('Sample data — switch to live data in Settings → Analytics')).'</span>')
            : null;
    }

    protected function getHeaderActions(): array
    {
        $report = fn () => new AnalyticsReport(AnalyticsData::fromFilters($this->filters));

        return [
            ActionGroup::make([
                Action::make('reportPdf')->label(__('PDF'))->icon(Heroicon::OutlinedDocumentText)->action(fn () => $report()->pdf()),
                Action::make('reportExcel')->label(__('Excel'))->icon(Heroicon::OutlinedTableCells)->action(fn () => $report()->xlsx()),
            ])
                ->label(__('Download report'))
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->button(),
        ];
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('site')
                ->label(__('Website'))
                ->placeholder(__('Both websites'))
                ->options(Site::class),
            Select::make('days')
                ->label(__('Period'))
                ->options(collect(AnalyticsData::PERIODS)->mapWithKeys(fn ($d) => [$d => __('Last :count days', ['count' => $d])]))
                ->default(30)
                ->selectablePlaceholder(false),
        ]);
    }
}
