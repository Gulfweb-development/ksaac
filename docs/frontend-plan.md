# KSAAC public frontend — plan & status

Design source: `design/kac-selected/` (gitignored, static HTML). Stack: Laravel 13, Livewire 4 (single-file components, no Volt), Filament 5.
Smoke tests: chrome-devtools only; ask the user before anything needing a login.

## Decisions (agreed)

- Locale: Arabic at `/`, English under `/en/...`. `SetSiteLocale` reads the URL; session `SetLocale` stays for Filament.
- Links: `localized_url('path')`, `alternate_locale_url()` (app/helpers.php). Pages live in `routes/site.php` (registered once per locale; English names are `en.*`).
- Assets: design CSS/JS/images through Vite (`resources/css/site-{ar,en}.css`, `resources/js/site.js`, images via `Vite::asset('resources/images/site/...')`). Separate from Filament's `app.css`.
- `resources/images/` is gitignored (user's choice): copy `design/kac-selected/assets/images/*` → `resources/images/site/` before `npm run build`.
- Strings: JSON lang files, English text as key, Arabic in `ar.json`; `en.json` only where English display differs from the key (e.g. `stat.*`, `Society Publications`).
- Reusable Blade: `components/layouts/site.blade.php`, `components/site/*` (header, footer, util-bar, social, icon, section-head, marquee, book-card, news-row, story-card, conf-item, page-hero, news-card, news-meta, pagination, ⚡newsletter).
- Order: layout + home static ✅ → home dynamic from admin ✅ → **inner pages (in progress, see Phase 3 plan)** → data review → deploy.

## Status

| Phase | State |
|---|---|
| 1. Layout + static home (AR/EN) | ✅ Done — branch `feat/frontend-layout-home`, commit `797f1b6` (not pushed). Smoke-tested; `tests/Feature/ExampleTest.php` passes. |
| 2. Home dynamic (admin-managed) | ✅ Done — commits `9340a4b` (Glide removal), `80c82b5`, `9856983` (not pushed) — tests `tests/Feature/Site/HomePageTest.php`; smoke-tested `/` + `/en` + newsletter. Admin-edit smoke test passed: homepage sections (heading, hide/show), hero slide (title, image focus, rejects CSS injection), news place + date, menu label + badge. |
| 3. Inner pages (about, board, assembly, news, events, projects, publications, library, kids, stories, contact, purchase + details) | In progress |
| 3a. News list + detail (`/news`, `/news/{slug}`, `/en/...`) | ✅ Built (2026-12-14, committing) — `Site\NewsController`, `pages/news/{index,show}`, components `site/page-hero`, `site/news-card`, `site/news-meta`, `site/pagination` (reuse for other inner pages). `News::published()` / `newestFirst()` scopes shared with home. Body rendered via Filament `RichContentRenderer::toHtml()` (sanitised). Header marks a menu item active on its child paths. List toolbar works server-side so it combines with pagination: `?q=` (`News::search()`: every word must appear in title/summary/place in either language, case-insensitive; punctuation, tashkeel and «اً» ignored, alef/hamza, ة/ه, ى/ي interchangeable) and `?year=` chips (years of dated news; undated news only under "All"), 9 per page, filters kept in page links. Typing updates results live (debounced fetch swaps `[data-live-part]` blocks, `form[data-live-search]` in `js/site/pages.js`); Enter still submits without JS. Tests `tests/Feature/Site/NewsPageTest.php`. Not done: category chip (no field). Locally all published news are undated, so no year chips show until editors set dates (see Data review). |
| 3b. Publications list + detail (`/publications`, `/publications/{slug}`, `/en/...`) | ✅ Built (2026-12-14, uncommitted) — `Site\PublicationController`, `pages/publications/{index,show}`, `site/publication-card`. List: category sidebar with published counts (`?category=slug`), search title/author (`?q=`), sort newest/oldest/title (`?sort=`; undated last; title falls back to Arabic on EN) as a site dropdown (`.dd` links, not a native select), 12 per page; search updates live. Detail: cover, facts (author, publisher = KsaacSettings org name, category, year), description, share, 4 related from the same category; PDF button when a file is uploaded (via `download` route). Shared now: `HasSiteSearch` model concern (news + publications search), `rich_text()` helper (sanitised rich text with language fallback), `x-site.share`. Tests `tests/Feature/Site/PublicationPageTest.php`. "Order" buttons (cards + detail) go to the book's `purchase_url`, else `/purchase?book={id}`. Optional `publications.price` (KD) shows on the book page and purchase summary. Not done: design's subtitle and page-count lines (no fields). |
| 3c. Purchase request (`/purchase?book={id}`, `/en/purchase`) | ✅ Built (2026-12-14, uncommitted) — user decisions: store in admin + email the society, bank details editable, optional book price. Page `pages/purchase` + Livewire SFC `site.purchase-form` (`components/site/⚡purchase-form`): book (preselected from `?book=`), quantity, name, phone, email, address, optional receipt (jpg/png/webp/pdf ≤ 5 MB), message; live order summary; validation in AR/EN; 5 requests / 10 min per IP. Saves `PurchaseRequest` (receipt = media on the private `local` disk), emails `KsaacSettings::email` in Arabic (`PurchaseRequested`, reply-to buyer; mail failure is reported, request still saved). Admin: KSAAC → Purchase Requests (list, view with signed receipt link, mark handled, badge = open requests; no create/edit; Shield policy `PurchaseRequestPolicy`). Bank box from KSAAC Website settings → Bank transfer (holder, bank, SWIFT, accounts repeater; seeded with the design's details). Shared: `x-site.form-field` (label + error). Tests `tests/Feature/Site/PurchasePageTest.php`. Local smoke test left purchase request #1 ("Smoke test request (delete me)") — delete it in admin. |
| 3c. Conferences `/events` list + detail | ✅ Built (2026-12-14) — `Site\ConferenceController`, `pages/events/{index,show}`. `Conference::published()` / `newestFirst()` (undated last) / `search()` (title, venue, summary) / `dateText()` (single day, "23–24 October 2017", cross-month/year ranges), shared with home. List: search + sort dropdown (newest/oldest/name) like publications, live search, 10 per page; date column shows day or day range, undated → "From the Society's archive"; no image → building icon. Detail: date/venue meta, image, body (falls back to summary), gallery, share; sidebar facts (date, venue, organizer = KsaacSettings org name), documents (`files` media via `download` route), 4 other events. Tests `tests/Feature/Site/ConferencePageTest.php`. Not done: design's type chip, "funded by" fact, structured dims/phases blocks (no fields; editors can write them in the body). Data: conference 1's title contains its date and venue, venue fields empty. |
| 3d. Projects list + detail (`/projects`, `/projects/{slug}`, `/en/...`) | ✅ Built (2026-12-14, uncommitted) — `Site\ProjectController`, `pages/projects/{index,show}`. `Project::published()` / `newestFirst()` (by `started_on`, undated last, then id desc) / `search()` (title, summary). List: search + sort dropdown (newest/oldest/name) like events, live search, 12 per page, `.pgrid` cards; card text = summary, else start of the body; no image → target icon. Detail: image, body (falls back to summary), share; sidebar facts (start year when set, organizer), 4 other projects. Tests `tests/Feature/Site/ProjectPageTest.php`. Not done: design's type chip and structured facts (research count, phases) — no fields; `.pimg.fit` (contain for portrait covers) not used, images always cover-cropped. Data: all 10 projects undated with no summary, so the list shows id order (reverse of the design's) and body excerpts; most share the same placeholder image. Home `project()` still uses its own `where('is_published')` query (left as is). |
| 3e. Kids corner list + story page (`/kids`, `/kids/{slug}`, `/en/...`) | ✅ Built (2026-12-14, uncommitted) — `Site\KidsStoryController`, `pages/kids/{index,show}`. `KidsStory::published()` / `ordered()` (admin sort, shared with home). List: all published stories (no pagination/search, few stories), cover on `cover_color` or design palette, page-count badge, description as the credits line, Google Play card from `KsaacSettings::android_app_url` (hidden when empty). Story: page-by-page reader (`[data-reader]` in `js/site/pages.js`; page/alt strings now come from `data-count`/`data-alt`, arrow keys + swipe follow page direction, LTR flips the nav arrows), thumbnails, PDF button when `file` is uploaded, 3 other stories. Tests `tests/Feature/Site/KidsPageTest.php`. Not done: design's age badge and separate author/illustrator credits, "about the series" link and note (no fields; editors can put credits in the description). Data: stories have Arabic titles only and no description. |
| 3f. About, board, general assembly (`/about`, `/board`, `/assembly`, `/en/...`) | ✅ Built (2026-12-14) — `Site\AboutController`, `pages/about/{index,board,assembly}`, `x-site.about-tabs`. About: admin page slug `about` (site ksaac; title, meta description as subtitle, body, `featured` image, else the design photo), org name heading, facts (1980 and 20 founders fixed; board count and assembly count live), links to board/assembly; 404 when the page is unpublished. Board: `BoardMember` active, admin order; new fields `summary`, `bio` (plain text, one point per line); members with a bio get a full card (5 points, rest under «Show full biography»), others a compact card; first member styled as chair. Assembly: KSAAC Website settings → General Assembly (members: title + name; deceased: name + year), seeded with the design's lists. `KsaacContentSeeder::boardMembers()` seeds the design's 7 members with photos when the table is empty. LTR overrides for bio bullets and link arrows. Tests `tests/Feature/Site/AboutPageTest.php`. Data: the `about` page still has the seeded one-line placeholder (imported text sits in pages `about-3`/`about-1`/`about-4`) and no meta description; board bios and assembly names are Arabic only. |
| 3g. Information center, contact (`/library`, `/contact`, `/en/...`); purchase page done in 3c | ✅ Built (2026-12-14) — Library: `Site\LibraryController`, `pages/library`. One catalogue over published publications, projects, news, events and kids stories (publications first). Quick search `?q=` uses each model's `search()` scope (publication category counts as subject; `KidsStory` and `PublicationCategory` now searchable); live while typing. Advanced `?mode=adv&subject=&author=&title=&publisher=`: fields combine; subject/author only match publications; publisher matches the society name (all items) or nothing. `search()` takes optional columns. Tabs are links (no JS); 20 per page; matched words highlighted; suggested topics (Arabic) link to `?q=`; header search box Enter → `/library?q=` (old client-side catalogue JS removed). Contact: `pages/contact` + Livewire SFC `site.contact-form` (name, email, phone, subject choice, message) → `ContactMessage` (subject stored in Arabic) + `ContactMessageReceived` email to `KsaacSettings::email` (reply-to sender; mail failure reported, message kept), 5 per 10 min per IP; details cards from KSAAC settings, social links from admin, Google map (fixed design query). Design JS contact stub removed. "Contact Us" Arabic corrected to «اتصل بنا» (seeded menu item label in the DB still says «إتصل بنا»: edit in admin → Menu). Tests `LibraryPageTest`, `ContactPageTest`. Not done: design's «إصدار مشروع» kind (project outputs are not modelled); separate PO box card (it is part of the address text). Local smoke test left contact message #7 ("Smoke test (delete me)"). |
| 3h. Site search (top-bar box + advanced panel → `/library`) | ✅ Built (2026-12-14) — no separate results page: the information center is the site search (as in the design). Top-bar box: Enter → `/library?q=` (3g). Advanced panel (`util-bar`) is a GET form to `/library` with `q`, `section`, `from`, `to`, `author`; journal option removed (journal articles are not in the catalogue). `LibraryController` reads every text field whatever the tab and adds `?section=` (publications/projects/news/events/kids) and `?from=`/`?to=` (year range; undated items drop out; filtered after loading, see `shortcut:`); filters stay as hidden inputs in the library forms (live search keeps them), shown as «Filtered by …» with a remove link. Old `data-action="nosubmit"` JS removed. Tests in `LibraryPageTest`. |
| 3i. SEO URLs: `?lang=` → `/en` prefix | ✅ Built (2026-12-14) — `Seo::localeUrl()`: KSAAC Arabic at `/{path}`, English at `/en/{path}` (JAC keeps `?lang=`; its public site is not built). Used by `Seo::url()` (canonical, hreflang, og:url, sitemap), sitemap home alternates and the JSON-LD breadcrumb home. Paths fixed: conferences → `events`, kids stories → `kids`. Sitemap skips KSAAC admin pages without a route for their slug (imported `about-1`/`about-3`/`about-4`). Demo analytics paths updated. Tests in `tests/Feature/Admin/SeoTest.php`. Checked locally: all 254 sitemap URLs (127 × ar/en) return 200; `/en/events/{slug}` canonical, hreflang and breadcrumbs point at `/en`. |
| 4. Data review with client (see below) | After Phase 3 |
| 5. Deploy (see below; decide front-end build first) | After data review |

## Phase 3 plan — inner pages

One page group per step, in the order above. Each step:
- Route in `routes/site.php` (design paths: `news`, `publications`, `events`, `projects`, `kids`, `about`, `board`, `assembly`, `library`, `contact`, `purchase`), thin controller in `app/Http/Controllers/Site`, views in `pages/{section}/{index,show}.blade.php`.
- Reuse `site/page-hero`, card components, `site/pagination`, the live search pattern (`form[data-live-search]` + `[data-live-part]`) and the News query style (`published()`/`newestFirst()`/`search()` scopes on the model).
- Detail pages: 404 for unpublished/unknown slug, `x-seo` with the model, rich text via `RichContentRenderer::toHtml()`.
- Strings in `ar.json`; feature tests in `tests/Feature/Site/{Section}PageTest.php` (both locales, hidden/404 cases); `npm run build` + chrome-devtools smoke test (desktop + mobile).
- Commit per page group; update this table.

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

## Data review (after all pages are built)

Content gaps, not code; review with the client once inner pages exist:
- Imported news have no publish date or summary (cards show no date/excerpt). The admin form requires a publish date, so editors must set one before they can save an imported news item.
- Conferences have no venue.
- ✅ About page (admin page `about`): `KsaacContentSeeder::aboutPage()` fills the design text (AR + EN translation), subtitle and photo where still placeholder/empty, and unpublishes the imported `about-1`, `about-3`, `about-4`. Re-running `import:live ksaac` republishes those three; run the seeder after any import. Client to review the English text.
- Most imported records are Arabic only; English pages fall back to the Arabic text.
- Stat "years of service" is a fixed number in admin → update yearly, or make it computed.

## Deploy (after all pages are done and tested)

Server: clone from git, then `bash scripts/deploy.sh` (git pull → composer install → migrate → shield:generate → optimize).
Already covered by `deploy.sh`: `composer install` (drops spatie/laravel-glide), `php artisan migrate --force` (new columns + homepage settings migration), cache clear/optimize.

**Missing from `deploy.sh`:**

1. Front-end build — every deploy. `public/build` and `resources/images/` are gitignored, so the server has neither.
   ```bash
   # one-time: copy design images (not in git) to the server
   rsync -a design/kac-selected/assets/images/ user@server:/path/to/ksaac/resources/images/site/
   # every deploy (add to scripts/install_deps.sh after composer install)
   npm ci && npm run build
   ```
   Alternative: build locally and upload `public/build/`, or un-ignore `resources/images/site` so the server can build from git. Decide before deploy.
2. One-time, first deploy of Phase 2 (design menu/social links replace the old seeded rows; skip if the admin already edited them):
   ```bash
   php artisan tinker --execute "App\Models\MenuItem::where('site','ksaac')->whereNull('parent_id')->get()->each->delete(); App\Models\SocialLink::where('site','ksaac')->delete();"
   php artisan db:seed --class=KsaacContentSeeder --force
   php artisan media-library:regenerate --only-missing --force
   ```
3. If a queue worker runs (`QUEUE_CONNECTION=database`): `php artisan queue:restart` after deploy, so workers load new code.
4. Purchase requests email the address in KSAAC Website settings → Contact details → Email, so the server needs a real mailer in `.env` (`MAIL_MAILER`, host, credentials, `MAIL_FROM_ADDRESS`); locally mail only goes to the log. Shield permissions for Purchase Requests come from `shield:generate` in `scripts/migrate.sh`; give non-super-admin roles access in admin → Roles.
