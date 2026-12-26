<?php

namespace App\Support\Seo;

use App\Enums\Site;
use App\Models\Article;
use App\Models\SocialLink;
use App\Models\Video;
use App\Settings\JacSettings;
use App\Settings\KsaacSettings;
use App\Settings\SeoSettings;
use App\Support\Visitor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** Everything <x-seo> prints in <head>, for one content record or a plain page (home, listings). */
class SeoTags
{
    public readonly Site $site;

    public readonly string $locale;

    private readonly SeoSettings $settings;

    /** @param array<string, string> $breadcrumbs name => url, without Home (added automatically) */
    public function __construct(
        public readonly ?Model $model = null,
        private readonly ?string $pageTitle = null,
        private readonly ?string $pageDescription = null,
        private readonly array $breadcrumbs = [],
    ) {
        $this->site = $model && Seo::enabled($model) ? Seo::site($model) : Visitor::site(request());
        $this->locale = app()->getLocale();
        $this->settings = app(SeoSettings::class);
    }

    public function title(): string
    {
        if (! $this->model) {
            return Seo::title(null, $this->pageTitle, $this->site) ?: $this->siteName();
        }

        return Seo::title($this->seo('title'), $this->model->getTranslation('title', $this->locale), $this->site);
    }

    public function description(): ?string
    {
        $text = $this->model ? ($this->seo('description') ?: Seo::text($this->model, Seo::config($this->model)['description'], $this->locale)) : $this->pageDescription;
        $text = $text ?: ($this->settings->for('default_description', $this->site)[$this->locale] ?? null);

        return $text ? Seo::limit($text, 300) : null;
    }

    public function robots(): ?string
    {
        $flags = array_keys(array_filter(['noindex' => $this->model?->seo?->noindex, 'nofollow' => $this->model?->seo?->nofollow]));

        return $flags ? implode(', ', $flags) : null;
    }

    public function canonical(): string
    {
        return $this->model?->seo?->canonical_url ?: $this->url($this->locale);
    }

    /** Language → address of this page in that language (plus x-default). */
    public function alternates(): array
    {
        $urls = collect(config('app.supported_locales'))->mapWithKeys(fn (string $l) => [$l => $this->url($l)])->all();

        return $urls + ['x-default' => $this->url()];
    }

    public function image(): ?string
    {
        $image = $this->model?->seo?->image;
        $collection = $this->model && Seo::enabled($this->model) ? Seo::config($this->model)['image'] : null;

        return match (true) {
            filled($image) => Storage::disk('public')->url($image),
            $collection && filled($url = $this->model->getFirstMediaUrl($collection)) => $url,
            $this->model instanceof Video && filled($thumb = $this->youtubeThumbnail()) => $thumb,
            filled($default = $this->settings->for('default_image', $this->site)) => Storage::disk('public')->url($default),
            default => null,
        };
    }

    public function imageAlt(): ?string
    {
        return $this->seo('image_alt') ?: null;
    }

    public function ogType(): string
    {
        return $this->model && ! in_array($this->schemaType(), ['WebPage', 'PublicationIssue'], true) ? 'article' : 'website';
    }

    /** @return array<string, string> meta name => content */
    public function verification(): array
    {
        return array_filter([
            'google-site-verification' => $this->settings->for('google_verification', $this->site),
            'msvalidate.01' => $this->settings->for('bing_verification', $this->site),
        ]);
    }

    /** Google Scholar tags for journal articles: list of [name, content]. */
    public function citations(): array
    {
        if (! $this->model instanceof Article) {
            return [];
        }

        $article = $this->model->loadMissing('issue.volume');
        $lang = $article->language ?: $this->locale;
        $issue = $article->issue;
        $pdf = $article->getFirstMedia('file');
        $locked = $issue?->is_current && config('app.jac_subscriptions');

        $tags = [
            ['citation_title', $article->getTranslation('title', $lang)],
            ...collect(explode($lang === 'ar' ? '، ' : ', ', $article->authorNames($lang)))->filter()->map(fn ($name) => ['citation_author', $name]),
            ['citation_publication_date', $issue?->published_on?->format('Y/m/d') ?? (string) $issue?->volume?->year],
            ['citation_journal_title', app(JacSettings::class)->name[$lang] ?? null],
            ['citation_volume', $issue?->volume?->number],
            ['citation_issue', $issue?->number],
            ['citation_firstpage', $article->page_from],
            ['citation_lastpage', $article->page_to],
            ['citation_doi', $article->doi],
            ['citation_language', $lang],
            ['citation_pdf_url', $pdf && ! $locked ? route('download', $pdf) : null],
            ['citation_abstract_html_url', $this->url()],
        ];

        return array_values(array_filter($tags, fn (array $tag) => filled($tag[1])));
    }

    /** JSON-LD @graph: Organization, the content item, breadcrumbs. */
    public function jsonLd(): array
    {
        $graph = [$this->organization()];

        if ($this->model && Seo::enabled($this->model)) {
            $graph[] = $this->item();
        }

        $crumbs = $this->breadcrumbs ?: ($this->model ? [$this->model->getTranslation('title', $this->locale) => $this->canonical()] : []);
        if ($crumbs) {
            $graph[] = [
                '@type' => 'BreadcrumbList',
                'itemListElement' => collect([$this->siteName() => Seo::localeUrl($this->site, '', $this->locale)] + $crumbs)
                    ->map(fn ($url, $name) => ['name' => $name, 'item' => $url])
                    ->values()
                    ->map(fn ($crumb, $i) => ['@type' => 'ListItem', 'position' => $i + 1] + $crumb)
                    ->all(),
            ];
        }

        return ['@context' => 'https://schema.org', '@graph' => $graph];
    }

    private function item(): array
    {
        $m = $this->model;
        $type = $this->schemaType();
        $name = $m->getTranslation('title', $this->locale);
        $published = $m->published_at ?? $m->published_on ?? $m->starts_on ?? $m->created_at;

        $item = array_filter([
            '@type' => $type,
            '@id' => $this->canonical().'#item',
            'url' => $this->canonical(),
            in_array($type, ['Article', 'NewsArticle', 'ScholarlyArticle'], true) ? 'headline' : 'name' => $name,
            'description' => $this->description(),
            'image' => $this->image(),
            'inLanguage' => $m instanceof Article ? $m->language : $this->locale,
            'datePublished' => $published?->toIso8601String(),
            'dateModified' => $m->updated_at?->toIso8601String(),
            'publisher' => ['@id' => $this->organizationId()],
        ]);

        return array_filter($item + match ($type) {
            'Event' => [
                'startDate' => $m->starts_on?->toDateString(),
                'endDate' => $m->ends_on?->toDateString(),
                'eventStatus' => 'https://schema.org/EventScheduled',
                'location' => filled($venue = $m->getTranslation('venue', $this->locale)) ? ['@type' => 'Place', 'name' => $venue, 'address' => $venue] : null,
                'organizer' => ['@id' => $this->organizationId()],
            ],
            'ScholarlyArticle' => $m instanceof Article ? [
                'author' => collect($m->authors ?? [])->map(fn ($a) => ['@type' => 'Person', 'name' => ($a['name'][$m->language] ?? null) ?: collect($a['name'] ?? [])->filter()->first()])->filter(fn ($p) => $p['name'])->values()->all(),
                'pagination' => $m->pages(),
                'identifier' => $m->doi ? 'https://doi.org/'.$m->doi : null,
                'keywords' => $m->getTranslation('keywords', $m->language, false) ?: null,
                'isPartOf' => $m->issue ? ['@type' => 'PublicationIssue', 'issueNumber' => $m->issue->number, 'datePublished' => $m->issue->published_on?->toDateString()] : null,
            ] : [],
            'Book' => ['author' => in_array('author', $m->translatable, true) && filled($author = $m->getTranslation('author', $this->locale)) ? ['@type' => 'Person', 'name' => $author] : null],
            'VideoObject' => ['embedUrl' => $m->youtube_url ?? null, 'thumbnailUrl' => $this->youtubeThumbnail(), 'uploadDate' => $m->created_at?->toIso8601String()],
            'Article', 'NewsArticle' => ['author' => ['@id' => $this->organizationId()]],
            default => [],
        }, fn ($v) => filled($v));
    }

    private function organization(): array
    {
        $settings = $this->site === Site::Jac ? app(JacSettings::class) : app(KsaacSettings::class);
        $logo = $settings->logo;

        return array_filter([
            '@type' => 'Organization',
            '@id' => $this->organizationId(),
            'name' => $this->siteName(),
            'url' => Seo::baseUrl($this->site).'/',
            'logo' => $logo ? Storage::disk('public')->url($logo) : null,
            'email' => $settings->email,
            'telephone' => $settings->phone,
            'sameAs' => SocialLink::where('site', $this->site)->where('is_active', true)->orderBy('sort')->pluck('url')->all(),
        ]);
    }

    private function organizationId(): string
    {
        return Seo::baseUrl($this->site).'/#organization';
    }

    public function siteName(): string
    {
        $name = $this->site === Site::Jac ? app(JacSettings::class)->name : app(KsaacSettings::class)->org_name;

        return (string) ($name[$this->locale] ?? collect($name)->filter()->first() ?? config('app.name'));
    }

    public function schemaType(): string
    {
        return $this->model?->seo?->schema_type ?: Seo::config($this->model)['schema'];
    }

    private function url(?string $locale = null): string
    {
        if ($this->model && Seo::enabled($this->model)) {
            return Seo::url($this->model, $locale);
        }

        // Public site pages carry the language in the path (/ = ar, /en/... = en); x-default is Arabic.
        return alternate_locale_url($locale ?? 'ar');
    }

    private function seo(string $field): ?string
    {
        return $this->model?->seo?->getTranslation($field, $this->locale, false) ?: null;
    }

    private function youtubeThumbnail(): ?string
    {
        preg_match('~(?:youtu\.be/|v=|embed/|shorts/)([\w-]{11})~', (string) $this->model?->youtube_url, $id);

        return isset($id[1]) ? "https://i.ytimg.com/vi/{$id[1]}/hqdefault.jpg" : null;
    }
}
