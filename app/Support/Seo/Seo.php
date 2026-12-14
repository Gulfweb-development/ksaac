<?php

namespace App\Support\Seo;

use App\Enums\Site;
use App\Models\Article;
use App\Models\Award;
use App\Models\Conference;
use App\Models\Issue;
use App\Models\JournalNews;
use App\Models\KidsStory;
use App\Models\News;
use App\Models\Page;
use App\Models\Project;
use App\Models\Publication;
use App\Models\Video;
use App\Settings\SeoSettings;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Where each SEO-enabled model lives on the public sites and which of its columns feed SEO.
 * The public site routes must follow these paths: {site url}/{path}/{slug} ({site url}/{slug} for pages).
 */
class Seo
{
    /** site: null = from the record's own `site` column. description/body: translatable columns. image: media collection. */
    public const MODELS = [
        News::class => ['site' => 'ksaac', 'path' => 'news', 'description' => 'excerpt', 'body' => 'body', 'image' => 'image', 'schema' => 'NewsArticle'],
        Publication::class => ['site' => 'ksaac', 'path' => 'publications', 'description' => 'description', 'body' => 'description', 'image' => 'cover', 'schema' => 'Book'],
        Project::class => ['site' => 'ksaac', 'path' => 'projects', 'description' => 'summary', 'body' => 'body', 'image' => 'image', 'schema' => 'Article'],
        Conference::class => ['site' => 'ksaac', 'path' => 'events', 'description' => 'summary', 'body' => 'body', 'image' => 'image', 'schema' => 'Event'],
        KidsStory::class => ['site' => 'ksaac', 'path' => 'kids', 'description' => 'description', 'body' => 'description', 'image' => 'cover', 'schema' => 'Book'],
        Page::class => ['site' => null, 'path' => '', 'description' => 'meta_description', 'body' => 'content', 'image' => 'featured', 'schema' => 'WebPage'],
        Article::class => ['site' => 'jac', 'path' => 'articles', 'description' => 'abstract', 'body' => 'abstract', 'image' => null, 'schema' => 'ScholarlyArticle'],
        Issue::class => ['site' => 'jac', 'path' => 'issues', 'description' => 'theme', 'body' => null, 'image' => 'cover', 'schema' => 'PublicationIssue'],
        JournalNews::class => ['site' => 'jac', 'path' => 'news', 'description' => 'excerpt', 'body' => 'body', 'image' => 'image', 'schema' => 'NewsArticle'],
        Award::class => ['site' => 'jac', 'path' => 'awards', 'description' => 'description', 'body' => 'description', 'image' => 'image', 'schema' => 'WebPage'],
        Video::class => ['site' => 'jac', 'path' => 'videos', 'description' => null, 'body' => null, 'image' => null, 'schema' => 'VideoObject'],
    ];

    public const SCHEMA_TYPES = ['WebPage', 'Article', 'NewsArticle', 'ScholarlyArticle', 'Event', 'Book', 'PublicationIssue', 'VideoObject', 'CreativeWork'];

    public static function config(Model|string $model): array
    {
        return self::MODELS[is_string($model) ? $model : $model::class];
    }

    public static function site(Model $record): Site
    {
        $site = self::config($record)['site'];

        return $site ? Site::from($site) : ($record->site ?? Site::Ksaac);
    }

    public static function baseUrl(Site $site): string
    {
        return rtrim($site === Site::Jac ? config('app.jac_url') : config('app.url'), '/');
    }

    /** Own slug column, else the SEO slug, else the id. */
    public static function slug(Model $record): string
    {
        return (string) ($record->getAttribute('slug') ?: $record->seo?->slug ?: $record->getKey());
    }

    public static function hasOwnSlug(string $model): bool
    {
        return in_array('slug', (new $model)->getFillable(), true);
    }

    /** Public address of a record in one language (see localeUrl()). */
    public static function url(Model $record, ?string $locale = null): string
    {
        return self::localeUrl(self::site($record), ltrim(self::config($record)['path'].'/'.self::slug($record), '/'), $locale);
    }

    /**
     * {site url}/{path} in one language, so hreflang has distinct URLs.
     * KSAAC carries the language in the path (Arabic at /, English under /en; null = Arabic).
     * JAC: ?lang=xx, which SetLocale honours.
     */
    public static function localeUrl(Site $site, string $path, ?string $locale = null): string
    {
        $base = self::baseUrl($site);
        $path = trim($path, '/');

        if ($site === Site::Ksaac) {
            return $locale === 'en' ? $base.'/en'.($path === '' ? '' : '/'.$path) : $base.'/'.$path;
        }

        return $base.'/'.$path.($locale ? '?lang='.$locale : '');
    }

    /** <title> text: a custom SEO title is used as is; otherwise the record title goes through the site's template. */
    public static function title(?string $custom, ?string $title, Site $site): string
    {
        if (filled($custom)) {
            return $custom;
        }

        $template = app(SeoSettings::class)->for('title_template', $site) ?: '%title%';

        return filled($title) ? str_replace('%title%', $title, $template) : '';
    }

    /** Plain text of a translatable column in one language ('' when the model has no such column). */
    public static function text(Model $record, ?string $column, string $locale): string
    {
        if (! $column) {
            return '';
        }

        return self::plain($record->getTranslation($column, $locale, false));
    }

    /** Rich-editor state (HTML string or editor JSON) → plain text. */
    public static function plain(mixed $value): string
    {
        if (is_array($value)) {
            $value = RichContentRenderer::make($value)->toHtml();
        }

        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('</p>', "</p>\n", (string) $value)))));
    }

    public static function limit(string $text, int $chars = 160): string
    {
        return Str::limit($text, $chars, '…', preserveWords: true);
    }

    public static function enabled(Model|string $model): bool
    {
        return isset(self::MODELS[is_string($model) ? $model : $model::class]);
    }
}
