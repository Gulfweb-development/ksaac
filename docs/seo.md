# SEO on the public sites

The admin stores SEO per content record (`seo_meta`, edited in the **SEO** section of each form) and site-wide
defaults in **Settings → SEO**. The public Blade layouts only need one component.

## 1. Head tags

Put `<x-seo>` in the `<head>` of both public layouts, next to `<x-ga4 />`, and remove any hand-written `<title>`:

```blade
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-seo :model="$record ?? null" :title="$title ?? null" :breadcrumbs="$breadcrumbs ?? []" />
    <x-ga4 />
</head>
```

- **Detail page** (a news item, article, conference…): pass the model — `<x-seo :model="$news" />`.
  Title, description, image, canonical, hreflang, Open Graph, JSON-LD and (JAC articles) Google Scholar
  `citation_*` tags all come from the record, its SEO section and the settings.
- **Other pages** (home, listings, contact): pass a title and optional description / breadcrumbs —
  `<x-seo :title="__('News')" :breadcrumbs="[__('News') => url('/news')]" />`. Home is added to breadcrumbs automatically.

It prints: `<title>` (site title template), meta description, robots (noindex/nofollow), canonical, hreflang
ar/en/x-default, Search Console / Bing verification, Open Graph + Twitter card, `citation_*` (articles) and one
JSON-LD `@graph` with Organization (name, logo, contact, social links from the site settings), the content item
(Article, NewsArticle, ScholarlyArticle, Event, Book, VideoObject… — editors can override the type) and BreadcrumbList.

## 2. Routes the public site must follow

Sitemaps, canonical and hreflang links are built from `App\Support\Seo\Seo::MODELS`. Public routes must use the same
addresses, or that map must be updated with them:

| Site | Content | Address |
| --- | --- | --- |
| ksaac.org | News | `/news/{slug}` |
| | Publications | `/publications/{slug}` |
| | Projects | `/projects/{slug}` |
| | Conferences | `/conferences/{slug}` |
| | Kids stories | `/kids-stories/{seo slug or id}` |
| both | Pages | `/{slug}` (on the page's own site) |
| jac-kw.org | Articles | `/articles/{slug}` |
| | Issues | `/issues/{seo slug or id}` |
| | Journal news | `/news/{slug}` |
| | Awards | `/awards/{seo slug or id}` |
| | Videos | `/videos/{seo slug or id}` |

Models without their own slug column get an optional slug in their SEO section (`Seo::slug()` resolves it).

Languages share one address; `?lang=ar` / `?lang=en` selects the language (`SetLocale` honours it and remembers it in
the session). hreflang links use these addresses.

KSAAC addresses use `APP_URL`; JAC addresses use `JAC_URL` (default `https://` + `JAC_HOST`).

## 3. Generated automatically

- `/sitemap.xml` — per host (JAC host → JAC content, any other host → KSAAC). Published / visible records only,
  minus noindex and records with a canonical URL elsewhere. Each URL lists its ar/en alternates.
- `/robots.txt` — the robots text from Settings → SEO for that site, plus the `Sitemap:` line.
  (The old static `public/robots.txt` was removed so the route answers.)
- Redirects (**Settings → Redirects**) are applied by `ApplyRedirects` when a public GET would otherwise be a 404.
  A `Route::fallback` keeps unknown addresses inside the web middleware group so this works.

## 4. Scores

The SEO score (0–100, green ≥ 80, orange ≥ 50) is saved with each record's SEO section and shown in the tables and the
dashboard **SEO health** widget. After a bulk import or a title-template change, recalculate everything with:

```bash
php artisan seo:refresh
```
