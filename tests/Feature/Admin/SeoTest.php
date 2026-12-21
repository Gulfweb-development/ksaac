<?php

use App\Enums\Site;
use App\Filament\Pages\Seo as SeoSettingsPage;
use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Filament\Resources\News\Pages\CreateNews;
use App\Filament\Resources\News\Pages\EditNews;
use App\Filament\Resources\News\Pages\ListNews;
use App\Filament\Resources\Redirects\Pages\ManageRedirects;
use App\Filament\Widgets\SeoHealth;
use App\Models\Article;
use App\Models\Conference;
use App\Models\Issue;
use App\Models\News;
use App\Models\Page;
use App\Models\Redirect;
use App\Models\Video;
use App\Models\Volume;
use App\Settings\SeoSettings;
use App\Support\Seo\SeoAnalyzer;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

function seoBase(): string
{
    return rtrim(config('app.url'), '/');
}

function seoNews(array $attributes = []): News
{
    return News::create($attributes + [
        'title' => ['ar' => 'اجتماع مجلس الإدارة', 'en' => 'Board meeting on early childhood'],
        'slug' => 'board-meeting',
        'excerpt' => ['ar' => 'ملخص', 'en' => 'Summary'],
        'published_at' => now(),
        'is_published' => true,
    ]);
}

function seoArticle(array $issue = []): Article
{
    $volume = Volume::create(['number' => 27, 'title' => ['ar' => 'م27', 'en' => 'V27'], 'year' => 2026]);
    $issue = Issue::create($issue + ['volume_id' => $volume->id, 'number' => 108, 'title' => ['ar' => 'ع108', 'en' => 'I108'], 'published_on' => '2026-09-01', 'is_published' => true]);

    return Article::create([
        'issue_id' => $issue->id,
        'type' => 'field_research',
        'language' => 'en',
        'title' => ['ar' => 'اللعب', 'en' => 'Play and adjustment'],
        'slug' => 'play-and-adjustment',
        'authors' => [['name' => ['ar' => 'قاسم', 'en' => 'Qasem Alsarraf']], ['name' => ['en' => 'Sara Ali']]],
        'page_from' => 11,
        'page_to' => 42,
        'doi' => '10.1234/jac.108.1',
        'is_published' => true,
    ]);
}

test('seo section saves per record and stores the checklist score', function () {
    $this->actingAs(superAdmin(), 'admin');

    Livewire::test(CreateNews::class)
        ->fillForm([
            'title' => ['ar' => 'طفولة مبكرة', 'en' => 'Early childhood forum opens in Kuwait'],
            'slug' => 'early-childhood-forum',
            'published_at' => now(),
            'seo' => [
                'focus_keyword' => ['ar' => 'طفولة', 'en' => 'early childhood'],
                'description' => ['ar' => null, 'en' => 'The early childhood forum brings researchers and teachers together in Kuwait to share new studies on how young children learn and play.'],
                'noindex' => true,
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $news = News::firstWhere('slug', 'early-childhood-forum');

    expect($news->seo)->not->toBeNull()
        ->and($news->seo->getTranslation('focus_keyword', 'en'))->toBe('early childhood')
        ->and($news->seo->noindex)->toBeTrue()
        ->and($news->seo->score)->toBeGreaterThan(0)->toBe(SeoAnalyzer::forRecord($news)->score());

    Livewire::test(EditNews::class, ['record' => $news->getRouteKey()])
        ->assertSee('Google preview')
        ->assertSee('Focus keyword appears in the SEO title');

    Livewire::test(ListNews::class)->assertCanSeeTableRecords([$news])->assertTableColumnExists('seo.score');
});

test('analyzer checks keyword placement and lengths, arabic-insensitive', function () {
    $good = new SeoAnalyzer(['en' => [
        'keyword' => 'early childhood',
        'title' => 'Early childhood forum opens in Kuwait this autumn',
        'description' => str_pad('Early childhood research and practice ', 140, 'x'),
        'slug' => 'early-childhood-forum',
        'text' => 'Early childhood matters. '.str_repeat('word ', 310),
        'image' => true,
        'alt' => 'Children playing',
        'has_body' => true,
    ]]);
    $empty = new SeoAnalyzer(['en' => ['keyword' => '', 'title' => 'Hi', 'description' => '', 'slug' => 'x', 'text' => '', 'image' => false, 'alt' => '', 'has_body' => true]]);

    expect($good->score())->toBe(100)
        ->and($empty->score())->toBe(0)
        ->and(SeoAnalyzer::color(100))->toBe('success')
        ->and(SeoAnalyzer::color(60))->toBe('warning')
        ->and(SeoAnalyzer::color(10))->toBe('danger')
        ->and(SeoAnalyzer::normalize('الطفولة المُبكّرة'))->toBe(SeoAnalyzer::normalize('الطفوله المبكره'))
        ->and(SeoAnalyzer::lengthStatus(45, 30, 60))->toBe('good')
        ->and(SeoAnalyzer::lengthStatus(64, 30, 60))->toBe('warn')
        ->and(SeoAnalyzer::lengthStatus(0, 30, 60))->toBe('bad');
});

test('seo component prints meta, hreflang, open graph and json-ld', function () {
    app()->setLocale('en');
    $news = seoNews();
    $news->seo()->create(['description' => ['en' => 'Custom description'], 'nofollow' => true]);

    $html = Blade::render('<x-seo :model="$model" />', ['model' => $news->fresh()]);

    expect($html)
        ->toContain('<title>Board meeting on early childhood | KSAAC</title>')
        ->toContain('<meta name="description" content="Custom description">')
        ->toContain('<meta name="robots" content="nofollow">')
        ->toContain('hreflang="ar" href="'.seoBase().'/news/board-meeting"')
        ->toContain('hreflang="en" href="'.seoBase().'/en/news/board-meeting"')
        ->toContain('hreflang="x-default" href="'.seoBase().'/news/board-meeting"')
        ->toContain('<link rel="canonical" href="'.seoBase().'/en/news/board-meeting">')
        ->toContain('property="og:title"')
        ->toContain('"@type":"NewsArticle"')
        ->toContain('"@type":"Organization"')
        ->toContain('"@type":"BreadcrumbList"');
});

test('journal articles get google scholar citation tags and a pdf link', function () {
    Storage::fake('local');
    $article = seoArticle();
    $pdf = $article->addMedia(UploadedFile::fake()->create('paper.pdf', 20, 'application/pdf'))->toMediaCollection('file');

    $html = Blade::render('<x-seo :model="$model" />', ['model' => $article]);

    expect($html)
        ->toContain('<meta name="citation_title" content="Play and adjustment">')
        ->toContain('<meta name="citation_author" content="Qasem Alsarraf">')
        ->toContain('<meta name="citation_author" content="Sara Ali">')
        ->toContain('<meta name="citation_publication_date" content="2026/09/01">')
        ->toContain('<meta name="citation_volume" content="27">')
        ->toContain('<meta name="citation_firstpage" content="11">')
        ->toContain('<meta name="citation_doi" content="10.1234/jac.108.1">')
        ->toContain('<meta name="citation_pdf_url" content="'.route('download', $pdf).'">')
        ->toContain('"@type":"ScholarlyArticle"')
        ->toContain('https://jac-kw.org/articles/play-and-adjustment');
});

test('locked current-issue pdfs are left out of citation tags', function () {
    Storage::fake('local');
    config(['app.jac_subscriptions' => true]);
    $article = seoArticle(['is_current' => true]);
    $article->addMedia(UploadedFile::fake()->create('paper.pdf', 20, 'application/pdf'))->toMediaCollection('file');

    expect(Blade::render('<x-seo :model="$model" />', ['model' => $article]))->not->toContain('citation_pdf_url');
});

test('sitemap lists published, indexable content for the requested site only', function () {
    $news = seoNews();
    $hidden = seoNews(['slug' => 'hidden-news']);
    $hidden->seo()->create(['noindex' => true]);
    seoNews(['slug' => 'draft-news', 'is_published' => false]);
    Page::create(['site' => Site::Ksaac, 'title' => ['ar' => 'من نحن', 'en' => 'About'], 'slug' => 'about', 'is_published' => true]);
    // Imported page with no public route: left out of the sitemap.
    Page::create(['site' => Site::Ksaac, 'title' => ['ar' => 'قديم'], 'slug' => 'about-3', 'is_published' => true]);
    Conference::create(['title' => ['ar' => 'مؤتمر'], 'slug' => 'forum', 'is_published' => true]);
    Page::create(['site' => Site::Jac, 'title' => ['ar' => 'عن المجلة', 'en' => 'About JAC'], 'slug' => 'about-jac', 'is_published' => true]);
    Video::create(['title' => ['ar' => 'فيديو', 'en' => 'Video'], 'youtube_url' => 'https://youtu.be/dQw4w9WgXcQ', 'is_active' => true]);

    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee('<loc>'.seoBase().'/news/board-meeting</loc>', false)
        ->assertSee(seoBase().'/about', false)
        ->assertSee('hreflang="ar" href="'.seoBase().'/news/board-meeting"', false)
        ->assertSee('hreflang="en" href="'.seoBase().'/en/news/board-meeting"', false)
        ->assertSee('hreflang="en" href="'.seoBase().'/en"', false)
        ->assertSee('<loc>'.seoBase().'/events/forum</loc>', false)
        ->assertDontSee('?lang=', false)
        ->assertDontSee('about-3')
        ->assertDontSee('hidden-news')
        ->assertDontSee('draft-news')
        ->assertDontSee('about-jac')
        ->assertDontSee('videos');

    $this->get('http://jac-kw.org/sitemap.xml')
        ->assertOk()
        ->assertSee('https://jac-kw.org/about-jac', false)
        ->assertSee('https://jac-kw.org/videos/', false)
        ->assertDontSee('board-meeting');
});

test('robots.txt serves the per-site setting plus the sitemap line', function () {
    $settings = app(SeoSettings::class);
    $settings->robots = ['ksaac' => "User-agent: *\nDisallow: /private", 'jac' => "User-agent: *\nAllow: /"];
    $settings->save();

    $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /private')->assertSee('Sitemap: '.seoBase().'/sitemap.xml');
    $this->get('http://jac-kw.org/robots.txt')->assertOk()->assertSee('Allow: /')->assertSee('Sitemap: https://jac-kw.org/sitemap.xml');
});

test('seo settings save per site and feed the title template', function () {
    $this->actingAs(superAdmin(), 'admin');

    Livewire::test(SeoSettingsPage::class)
        ->fillForm([
            'title_template' => ['ksaac' => '%title% — KSAAC Kuwait', 'jac' => '%title% | JAC'],
            'google_verification' => ['ksaac' => 'abc123', 'jac' => null],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    Livewire::test(SeoSettingsPage::class)
        ->fillForm(['title_template' => ['ksaac' => 'No placeholder', 'jac' => '%title%']])
        ->call('save')
        ->assertHasFormErrors(['title_template.ksaac']);

    app()->setLocale('en');
    $html = Blade::render('<x-seo :model="$model" />', ['model' => seoNews()]);

    expect($html)->toContain('<title>Board meeting on early childhood — KSAAC Kuwait</title>')
        ->toContain('<meta name="google-site-verification" content="abc123">');
});

test('redirects apply before a 404, count hits and prefer the site-specific rule', function () {
    Redirect::create(['from_path' => '/Old-Page/', 'to_url' => '/new-page', 'status_code' => 301]);
    Redirect::create(['from_path' => 'old-page', 'to_url' => 'https://jac-kw.org/new', 'status_code' => 302, 'site' => Site::Jac]);
    Redirect::create(['from_path' => '/off', 'to_url' => '/x', 'is_active' => false]);

    $this->get('/old-page')->assertRedirect(seoBase().'/new-page')->assertStatus(301);
    $this->get('http://jac-kw.org/old-page')->assertRedirect('https://jac-kw.org/new')->assertStatus(302);
    $this->get('/off')->assertNotFound();
    $this->get('/nothing-here')->assertNotFound();

    $rule = Redirect::firstWhere('site', null);
    expect($rule->from_path)->toBe('/old-page')
        ->and($rule->hits)->toBe(1)
        ->and($rule->last_hit_at)->not->toBeNull();
});

test('redirects match old addresses by their query string before the bare path', function () {
    Redirect::create(['from_path' => 'Publication_Details.aspx?id=124', 'to_url' => '/publications/publication-124']);
    Redirect::create(['from_path' => '/publication_details.aspx', 'to_url' => '/publications']);

    expect(Redirect::first()->from_path)->toBe('/publication_details.aspx?id=124');

    $this->get('/Publication_Details.aspx?id=124')->assertRedirect(seoBase().'/publications/publication-124');
    $this->get('/Publication_Details.aspx?id=999')->assertRedirect(seoBase().'/publications');
});

test('redirects manager creates rules and rejects duplicates', function () {
    $this->actingAs(superAdmin(), 'admin');

    Livewire::test(ManageRedirects::class)
        ->callAction('create', ['from_path' => '/old', 'to_url' => '/new', 'status_code' => 301])
        ->assertHasNoActionErrors();

    Livewire::test(ManageRedirects::class)
        ->callAction('create', ['from_path' => 'OLD/', 'to_url' => '/other', 'status_code' => 301])
        ->assertHasActionErrors(['from_path']);

    Livewire::test(ManageRedirects::class)
        ->callAction('create', ['from_path' => '/x', 'to_url' => 'not a url', 'status_code' => 301])
        ->assertHasActionErrors(['to_url']);

    expect(Redirect::sole()->from_path)->toBe('/old');
    $this->get('/admin/settings/redirects')->assertOk();
});

test('seo health widget lists weak content with edit links', function () {
    $this->actingAs(superAdmin(), 'admin');
    $news = seoNews();
    $article = seoArticle();

    Livewire::test(SeoHealth::class, ['pageFilters' => []])
        ->assertOk()
        ->assertSee('Board meeting on early childhood')
        ->assertSee(EditNews::getUrl(['record' => $news]))
        ->assertSee(EditArticle::getUrl(['record' => $article]));

    Livewire::test(SeoHealth::class, ['pageFilters' => ['site' => 'jac']])
        ->assertDontSee('Board meeting on early childhood');

    $this->get('/admin/settings/seo')->assertOk();
});
