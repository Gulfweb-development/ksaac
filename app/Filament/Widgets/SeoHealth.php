<?php

namespace App\Filament\Widgets;

use App\Enums\Site;
use App\Support\Seo\Seo;
use App\Support\Seo\SeoAnalyzer;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Facades\Filament;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Published content that needs SEO attention: no meta description, no image, or a weak score. Follows the dashboard site filter. */
class SeoHealth extends Widget
{
    use HasWidgetShield, InteractsWithPageFilters;

    public const WEAK = 50;

    private const LIMIT = 8;

    // Hidden from the dashboard; flip back to true to show it again.
    protected static bool $isDiscovered = false;

    protected static ?int $sort = 9;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.seo-health';

    protected function getViewData(): array
    {
        $items = $this->items();

        return [
            'counts' => [
                'description' => $items->where('no_description', true)->count(),
                'image' => $items->where('no_image', true)->count(),
                'weak' => $items->where('weak', true)->count(),
            ],
            'total' => $items->count(),
            'rows' => $items->filter(fn ($i) => $i['no_description'] || $i['no_image'] || $i['weak'])->sortBy('score')->take(self::LIMIT)->values(),
        ];
    }

    /** One entry per published record of every SEO-enabled model on the filtered site. */
    private function items(): Collection
    {
        $site = Site::tryFrom((string) ($this->pageFilters['site'] ?? ''));

        // shortcut: analyses every published record per render (hundreds). Read stored scores only if content reaches thousands.
        return collect(Seo::MODELS)
            ->filter(fn (array $config) => ! $site || $config['site'] === null || $config['site'] === $site->value)
            ->flatMap(function (array $config, string $model) use ($site) {
                $resource = Filament::getModelResource($model);
                $visible = in_array('is_published', (new $model)->getFillable(), true) ? 'is_published' : 'is_active';

                return $model::query()
                    ->with(['seo', 'media'])
                    ->where($visible, true)
                    ->when($site && $config['site'] === null, fn (Builder $q) => $q->where('site', $site))
                    ->get()
                    ->map(function ($record) use ($config, $resource) {
                        $analyzer = SeoAnalyzer::forRecord($record);
                        $inputs = collect($analyzer->inputs)->filter(fn ($in) => filled($in['title']));
                        $score = $record->seo?->score ?? $analyzer->score();

                        return [
                            'title' => $record->title,
                            'type' => $resource ? $resource::getModelLabel() : class_basename($record),
                            'url' => $resource ? $resource::getUrl('edit', ['record' => $record]) : null,
                            'score' => $score,
                            'no_description' => $config['description'] !== null && $inputs->contains(fn ($in) => blank($in['description'])),
                            'no_image' => $config['image'] !== null && ! head($analyzer->inputs)['image'],
                            'weak' => $score < self::WEAK,
                        ];
                    });
            })
            ->values();
    }
}
