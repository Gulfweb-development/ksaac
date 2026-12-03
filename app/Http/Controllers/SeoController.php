<?php

namespace App\Http\Controllers;

use App\Settings\SeoSettings;
use App\Support\Seo\Seo;
use App\Support\Visitor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** /sitemap.xml and /robots.txt for whichever site the request host belongs to. */
class SeoController extends Controller
{
    public function sitemap(Request $request): Response
    {
        $site = Visitor::site($request);
        $base = Seo::baseUrl($site);
        $home = ['loc' => $base.'/', 'lastmod' => null, 'alternates' => $this->alternates($base.'/')];

        // shortcut: built on every request (a few hundred rows). Cache it if content grows into the tens of thousands.
        $records = collect(Seo::MODELS)
            ->filter(fn (array $config, string $model) => $config['site'] === null || $config['site'] === $site->value)
            ->flatMap(fn (array $config, string $model) => $model::query()
                ->with('seo')
                ->when($config['site'] === null, fn (Builder $q) => $q->where('site', $site))
                ->where($this->visibleColumn($model), true)
                ->whereDoesntHave('seo', fn (Builder $q) => $q->where('noindex', true)->orWhereNotNull('canonical_url'))
                ->get())
            ->map(fn ($record) => [
                'loc' => Seo::url($record),
                'lastmod' => $record->updated_at?->toAtomString(),
                'alternates' => collect(config('app.supported_locales'))->mapWithKeys(fn ($l) => [$l => Seo::url($record, $l)])->all(),
            ]);

        return response()
            ->view('seo.sitemap', ['urls' => collect([$home])->concat($records)])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(Request $request): Response
    {
        $site = Visitor::site($request);
        $rules = rtrim((string) app(SeoSettings::class)->for('robots', $site));

        return response($rules."\n\nSitemap: ".Seo::baseUrl($site)."/sitemap.xml\n")
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    private function visibleColumn(string $model): string
    {
        return in_array('is_published', (new $model)->getFillable(), true) ? 'is_published' : 'is_active';
    }

    private function alternates(string $url): array
    {
        return collect(config('app.supported_locales'))->mapWithKeys(fn ($l) => [$l => $url.'?lang='.$l])->all();
    }
}
