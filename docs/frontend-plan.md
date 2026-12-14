# KSAAC public frontend — plan & status

Design source: `design/kac-selected/` (gitignored, static HTML). Stack: Laravel 13, Livewire 4 (Volt), Filament 5.
Smoke tests: chrome-devtools only; ask the user before anything needing a login.

## Decisions (agreed)

- Locale: Arabic at `/`, English under `/en/...`. `SetSiteLocale` reads the URL; session `SetLocale` stays for Filament.
- Links: `localized_url('path')`, `alternate_locale_url()` (app/helpers.php). Pages live in `routes/site.php` (registered once per locale; English names are `en.*`).
- Assets: design CSS/JS/images through Vite (`resources/css/site-{ar,en}.css`, `resources/js/site.js`, images via `Vite::asset('resources/images/site/...')`). Separate from Filament's `app.css`.
- `resources/images/` is gitignored (user's choice): copy `design/kac-selected/assets/images/*` → `resources/images/site/` before `npm run build`.
- Strings: JSON lang files, English text as key, Arabic in `ar.json`; `en.json` only where English display differs from the key (e.g. `stat.*`, `Society Publications`).
- Reusable Blade: `components/layouts/site.blade.php`, `components/site/*` (header, footer, util-bar, social, icon, section-head, marquee, book-card, news-row, story-card, conf-item).
- Order: layout + home static ✅ → **home dynamic from admin (next)** → inner pages.

## Status

| Phase | State |
|---|---|
| 1. Layout + static home (AR/EN) | ✅ Done — branch `feat/frontend-layout-home`, commit `797f1b6` (not pushed). Smoke-tested; `tests/Feature/ExampleTest.php` passes. |
| 2. Home dynamic (admin-managed) | ✅ Done (2026-12-14, uncommitted) — tests `tests/Feature/Site/HomePageTest.php`; smoke-tested `/` + `/en` + newsletter. Admin-edit smoke test not done (needs login). |
| 3. Inner pages (about, board, assembly, news, events, projects, publications, library, kids, stories, contact, purchase + details) | Not started |
| SEO follow-up: model URLs + sitemap still use `?lang=` (`Seo::url`, `SeoController::alternates`) → switch to `/en` prefix | Not started |

Static home content currently lives in `app/Http/Controllers/Site/HomeController.php` (arrays) and `resources/views/pages/home.blade.php` (hero, stats, about, journal, conferences, project, section headings).

## Phase 2 plan — make home dynamic

Admin already has most resources (Filament): HeroSlide, Stat, Publication, News, Conference, Project, KidsStory, Partner, SocialLink, MenuItem, NewsletterSubscriber, plus settings pages Homepage (`HomepageSettings`) and KsaacSite (`KsaacSettings`). Seeder: `KsaacContentSeeder`. Work is mostly wiring + filling field gaps.

### Section → source

| Home section | Source | Notes |
|---|---|---|
| Section order, visibility, eyebrow/title/lead | `HomepageSettings::sections` (key, visible, kicker, title, subtitle; bilingual) | Render sections in saved order via `@foreach` + one partial per key (`pages/home/sections/{key}.blade.php`). |
| Hero slides | `HeroSlide` where `site=ksaac`, active, sorted; media `image` | Gap: design slide 1 has 2 buttons (model has 1) and per-image `object-position`. |
| Stats | `Stat` active, sorted (`value`, `suffix`, `label`, `animate`) | `animate` → `<span class="count" style="--to:N">`; `suffix` "+" → `plus` class. |
| About | `HomepageSettings::about_*` | Mission box ↔ `about_quote` / `about_quote_by`? Confirm mapping. |
| Publications marquee | `Publication` published (+ `is_featured`?), latest N; media `cover` | Gap: cover background colour → add field or cycle a fixed palette. |
| News | `News` published, `published_at` desc; first = big card, next 3 = rows; media `image` | Gap: no place/location field (design shows a chip) → add translatable `location`. |
| Journal | `HomepageSettings::journal_*` | |
| Conferences | `Conference` published, latest; first = main card, next 4 = list | Meta line from venue + dates. |
| Latest project | `Project` `is_featured` latest (fallback latest published) | |
| Kids corner | `KidsStory` published, sorted; media `cover` | Gap: no slug (needed for story URL), no cover bg colour. Play button ← `KsaacSettings::android_app_url`. |
| Newsletter | Livewire/Volt component → `NewsletterSubscriber` (site=ksaac, locale) | Validate email, unique per site, rate-limit, success state replaces JS stub in `main.js`. |
| Partners marquee | `Partner` active, sorted; media `logo`; optional `url` | |
| Header nav | `MenuItem` site=ksaac, parents + children, `badge` | Keep the hardcoded array as fallback when empty? Decide. |
| Util bar / footer socials | `SocialLink` site=ksaac | Map `platform` enum → label/glyph. |
| Footer text, phone, email, address, copyright, logo | `KsaacSettings` | |

### Steps

1. Pull branch `feat/frontend-layout-home`, copy images, `npm ci && npm run build`, run `KsaacContentSeeder` (check what it seeds).
2. Verify each admin resource's form against the gaps above; add migrations + Filament fields only for confirmed gaps (ask user first: news location, publication/story cover colour, story slug, hero second button).
3. Refactor `HomeController` → query models/settings (eager-load media, `->take()` limits); keep the array shapes the components expect, or switch components to take models — pick one, keep views thin.
4. Split `home.blade.php` into per-section partials driven by `HomepageSettings::sections`.
5. Header/footer/util-bar read MenuItem / SocialLink / KsaacSettings (view composer or small class-based components).
6. Newsletter Volt component.
7. Images: use Spatie media URLs (consider existing Glide route `storage/.cache/...` for sizes).
8. Cache: optional `Cache::remember` for home data, flushed on model save — only if needed.
9. Tests: feature tests for home rendering seeded content in both locales, hidden section not rendered, newsletter subscribe (valid/duplicate/invalid).
10. Smoke test via chrome-devtools: `/` and `/en`, change content in admin (ask user for login), confirm it shows.

### Verified against code (2026-12-14)

- Glide route is gone (commit `aa4eaab`); no media conversions existed.
- Local DB: 103 publications (0 featured), 5 news, 4 conferences (venue empty), 10 projects (1 featured), 3 kids stories (Arabic title only), 0 hero slides, 20 seeded menu items (3-level tree, not the design nav), 3 placeholder social links. KsaacSettings phone/email/address/android URL empty.
- HomepageSettings defaults (order + copy) differ from the approved design.
- Newsletter: Livewire 4 single-file component (no Volt package; Livewire 4 SFC replaces it).

### Decisions (user, 2026-12-14)

- Add all missing fields: `hero_slides.highlight` (2nd coloured title line), `secondary_button_label/url`, `image_position`; `news.location`; `kids_stories.slug`; `publications.cover_color`, `kids_stories.cover_color` (empty → cycle design palette); `menu_items.icon`.
- Header nav from `MenuItem` (2 levels rendered); seeder tree replaced with the design nav.
- Images: Spatie media conversions (webp, non-queued); views fall back to the original until a conversion exists.
- Seed design content: hero slides, social links, menu; settings migration resets section order/copy, contact details and Play URL to the design.

### Build order

1. Migration + models + Filament fields for the gaps. Media conversions per model.
2. Translatable `fallbackAny` (EN pages show AR when EN is empty); `localized_value()` helper for bilingual settings arrays.
3. `HomeController` builds visible sections in saved order; data loaded only for visible sections. `pages/home.blade.php` loops partials in `pages/home/sections/*`. Components take models.
4. Header/social/footer via view composers (`App\View\Composers\SiteComposer`).
5. Newsletter Livewire SFC; JS stub removed.
6. Seeder + settings migration for design content. Tests. Smoke test.

Deploy steps: `php artisan migrate`, `php artisan db:seed --class=KsaacContentSeeder`, `php artisan media-library:regenerate --only-missing`.
Known data gaps (not code): imported news have no date/excerpt, conferences no venue, most imported records Arabic-only (English pages fall back to Arabic). Stat "years of service" is a fixed number in admin.

Deploy note: existing DBs keep their old menu/social rows (seeder skips non-empty tables). To adopt the design nav: delete `menu_items`/`social_links` where `site=ksaac`, then `php artisan db:seed --class=KsaacContentSeeder`.
