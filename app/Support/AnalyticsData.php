<?php

namespace App\Support;

use App\Enums\Site;
use App\Enums\SubmissionStatus;
use App\Models\Download;
use App\Models\PageView;
use App\Models\Submission;
use App\Settings\AnalyticsSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Every figure on the dashboard and reports comes from here, for one site (or both) and one date range.
 * In demo mode the same methods return stable sample figures, so the client can preview the dashboard.
 */
class AnalyticsData
{
    public const PERIODS = [7, 30, 90, 365];

    public function __construct(
        public readonly ?Site $site,
        public readonly CarbonImmutable $from,
        public readonly CarbonImmutable $to,
        public readonly bool $demo,
    ) {}

    /** @param array{site?: ?string, days?: int|string|null}|null $filters dashboard page filters */
    public static function fromFilters(?array $filters): self
    {
        $days = in_array((int) ($filters['days'] ?? 30), self::PERIODS, true) ? (int) ($filters['days'] ?? 30) : 30;
        $to = CarbonImmutable::today()->endOfDay();

        return new self(
            Site::tryFrom((string) ($filters['site'] ?? '')),
            $to->subDays($days - 1)->startOfDay(),
            $to,
            app(AnalyticsSettings::class)->demo_mode,
        );
    }

    public function days(): int
    {
        return (int) $this->from->diffInDays($this->to) + 1;
    }

    /** Same-length range immediately before this one, for "vs previous period". */
    public function previous(): self
    {
        return new self($this->site, $this->from->subDays($this->days()), $this->from->subSecond(), $this->demo);
    }

    /** @return list<string> Y-m-d for every day in range */
    public function dates(): array
    {
        return collect(range(0, $this->days() - 1))->map(fn ($i) => $this->from->addDays($i)->toDateString())->all();
    }

    /**
     * Daily values for one metric, zero-filled.
     *
     * @param  'views'|'visitors'|'downloads'  $metric
     * @return array<string, int> date => value
     */
    public function series(string $metric): array
    {
        return $this->seriesCache[$metric] ??= $this->loadSeries($metric);
    }

    /** @var array<string, array<string, int>> */
    private array $seriesCache = [];

    private function loadSeries(string $metric): array
    {
        $zero = array_fill_keys($this->dates(), 0);

        if ($this->demo) {
            return collect($zero)->map(fn ($_, $date) => DemoData::daily($metric, $this->site, $date))->all();
        }

        $rows = $this->query($metric === 'downloads' ? Download::query() : PageView::query())
            ->selectRaw('DATE(created_at) as day, '.($metric === 'visitors' ? 'COUNT(DISTINCT visitor)' : 'COUNT(*)').' as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        return array_replace($zero, array_intersect_key($rows->map(fn ($v) => (int) $v)->all(), $zero));
    }

    /** @param 'views'|'visitors'|'downloads' $metric */
    public function total(string $metric): int
    {
        // Visitor hashes rotate daily, so period visitors = sum of daily unique visitors.
        return array_sum($this->series($metric));
    }

    /** @return array<string, int> path => views */
    public function topPages(int $limit = 8): array
    {
        return $this->demo
            ? DemoData::ranked('pages', $this->site, $this->total('views'), $limit)
            : $this->ranked(PageView::query(), 'path', $limit);
    }

    /** @return array<string, int> file name => downloads */
    public function topDownloads(int $limit = 8): array
    {
        return $this->demo
            ? DemoData::ranked('downloads', $this->site, $this->total('downloads'), $limit)
            : $this->ranked(Download::query(), 'file_name', $limit);
    }

    /** @return array<string, int> referrer host ("Direct" when none) => views */
    public function referrers(int $limit = 8): array
    {
        $rows = $this->demo
            ? DemoData::ranked('referrers', $this->site, $this->total('views'), $limit)
            : $this->ranked(PageView::query(), "COALESCE(referrer_host, '')", $limit);

        return collect($rows)->mapWithKeys(fn ($count, $host) => [$host === '' ? __('Direct') : $host => $count])->all();
    }

    /** @return array<string, int> device => views */
    public function devices(): array
    {
        $rows = $this->demo
            ? DemoData::ranked('devices', $this->site, $this->total('views'), 3)
            : $this->ranked(PageView::query(), 'device', 3);

        return collect(['mobile', 'desktop', 'tablet'])->mapWithKeys(fn ($d) => [$d => $rows[$d] ?? 0])->all();
    }

    /** @return array<string, int> status label => submissions received in range (JAC only) */
    public function submissionsByStatus(): array
    {
        if ($this->site === Site::Ksaac) {
            return [];
        }

        $counts = $this->demo
            ? DemoData::submissions($this->days())
            : Submission::query()->whereBetween('created_at', [$this->from, $this->to])
                ->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status')->all();

        return collect(SubmissionStatus::cases())
            ->mapWithKeys(fn (SubmissionStatus $s) => [$s->getLabel() => (int) ($counts[$s->value] ?? 0)])
            ->all();
    }

    /** Percent change vs previous period, or null when there is nothing to compare with. */
    public static function change(int|float $current, int|float $previous): ?float
    {
        return $previous > 0 ? round(($current - $previous) / $previous * 100, 1) : null;
    }

    private function query(Builder $query): Builder
    {
        return $query
            ->whereBetween('created_at', [$this->from, $this->to])
            ->when($this->site, fn (Builder $q) => $q->where('site', $this->site));
    }

    /**
     * @param  string  $column  internal column or SQL expression (never user input)
     * @return array<string, int>
     */
    private function ranked(Builder $query, string $column, int $limit): array
    {
        return $this->query($query)
            ->selectRaw("{$column} as label, COUNT(*) as total")
            ->groupBy('label')
            ->orderByDesc('total')
            ->orderBy('label')
            ->limit($limit)
            ->pluck('total', 'label')
            ->map(fn ($v) => (int) $v)
            ->all();
    }
}
