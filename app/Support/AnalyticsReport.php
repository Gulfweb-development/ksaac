<?php

namespace App\Support;

use App\Filament\Support\TableExports;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Dashboard figures for the selected site + period as a downloadable PDF or Excel report. */
class AnalyticsReport
{
    public function __construct(private readonly AnalyticsData $data) {}

    public function title(): string
    {
        return __('Analytics report');
    }

    public function scope(): string
    {
        return ($this->data->site?->getLabel() ?? __('Both websites')).' · '
            .$this->data->from->translatedFormat('j M Y').' – '.$this->data->to->translatedFormat('j M Y')
            .($this->data->demo ? ' · '.__('Sample data') : '');
    }

    /** @return list<array{0: string, 1: list<string>, 2: list<list<string|int|float>>}> [title, headings, rows] */
    public function sections(): array
    {
        $d = $this->data;
        $p = $d->previous();
        $kpi = fn (string $label, string $metric) => [$label, $d->total($metric), $p->total($metric), self::percent(AnalyticsData::change($d->total($metric), $p->total($metric)))];
        $ranked = fn (array $rows) => collect($rows)->map(fn ($count, $label) => [(string) $label, $count])->values()->all();

        [$visitors, $downloads] = [$d->series('visitors'), $d->series('downloads')];
        $daily = collect($d->series('views'))
            ->map(fn ($views, $date) => [$date, $visitors[$date], $views, $downloads[$date]])
            ->values()->all();

        $sections = [
            [__('Summary'), [__('Measure'), __('This period'), __('Previous period'), __('Change')], [
                $kpi(__('Visitors'), 'visitors'),
                $kpi(__('Page views'), 'views'),
                $kpi(__('Downloads'), 'downloads'),
            ]],
            [__('Top pages'), [__('Page'), __('Views')], $ranked($d->topPages(20))],
            [__('Top downloads'), [__('File'), __('Downloads')], $ranked($d->topDownloads(20))],
            [__('Traffic sources'), [__('Source'), __('Views')], $ranked($d->referrers(20))],
            [__('Devices'), [__('Device'), __('Views')], collect($d->devices())->map(fn ($c, $k) => [__(ucfirst($k)), $c])->values()->all()],
        ];

        if ($submissions = $d->submissionsByStatus()) {
            $sections[] = [__('Journal submissions'), [__('Status'), __('Submissions')], $ranked($submissions)];
        }

        $sections[] = [__('Daily figures'), [__('Date'), __('Visitors'), __('Page views'), __('Downloads')], $daily];

        return $sections;
    }

    public function pdf(): StreamedResponse
    {
        $pdf = TableExports::pdfDocument($this->title(), [
            'sections' => $this->sections(),
            'scope' => $this->scope(),
            'summaryLabel' => __('Days'),
            'summaryValue' => $this->data->days(),
        ]);

        return response()->streamDownload(fn () => print ($pdf), $this->filename('pdf'), ['Content-Type' => 'application/pdf']);
    }

    /** One sheet per section. */
    public function xlsx(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $writer = new Writer;
            $writer->openToFile('php://output');
            $bold = (new Style)->setFontBold();

            foreach ($this->sections() as $i => [$title, $headings, $rows]) {
                $sheet = $i === 0 ? $writer->getCurrentSheet() : $writer->addNewSheetAndMakeItCurrent();
                $sheet->setName(Str::limit(str_replace(['[', ']', ':', '*', '?', '/', '\\'], '', $title), 28, ''));

                if ($i === 0) {
                    $writer->addRow(Row::fromValues([$this->title()], $bold));
                    $writer->addRow(Row::fromValues([$this->scope()]));
                    $writer->addRow(Row::fromValues([]));
                }

                $writer->addRow(Row::fromValues($headings, $bold));
                foreach ($rows as $row) {
                    $writer->addRow(Row::fromValues($row));
                }
            }

            $writer->close();
        }, $this->filename('xlsx'), ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    private function filename(string $extension): string
    {
        return 'analytics-'.($this->data->site?->value ?? 'all').'-'.$this->data->from->toDateString().'-to-'.$this->data->to->toDateString().'.'.$extension;
    }

    private static function percent(?float $change): string
    {
        return $change === null ? '—' : ($change > 0 ? '+' : '').Number::format($change, 1).'%';
    }
}
