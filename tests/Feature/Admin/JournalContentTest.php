<?php

use App\Enums\ArticleType;
use App\Enums\Site;
use App\Enums\SubscriptionPlan;
use App\Enums\SubscriptionRegion;
use App\Filament\Exports;
use App\Filament\Pages\JacHomepage;
use App\Filament\Pages\JacSite;
use App\Filament\Resources\Articles\Pages\CreateArticle;
use App\Filament\Resources\Articles\Pages\ListArticles;
use App\Filament\Resources\Awards\Pages\CreateAward;
use App\Filament\Resources\EditorialMembers\Pages\ListEditorialMembers;
use App\Filament\Resources\Issues\Pages\EditIssue;
use App\Filament\Resources\HeroSlides\Pages\CreateHeroSlide;
use App\Filament\Resources\HeroSlides\Pages\ListHeroSlides;
use App\Filament\Resources\Issues\RelationManagers\ArticlesRelationManager;
use App\Filament\Resources\SubscriptionPrices\Pages\ListSubscriptionPrices;
use App\Filament\Resources\Videos\Pages\CreateVideo;
use App\Filament\Support\TableExports;
use App\Models;
use App\Settings\JacSettings;
use Database\Seeders\JournalContentSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(superAdmin(), 'admin');
});

function journalIssue(int $volume = 28, int $number = 108): Models\Issue
{
    $vol = Models\Volume::firstOrCreate(['number' => $volume], ['title' => ['ar' => "المجلد $volume", 'en' => "Volume $volume"], 'year' => 2026]);

    return Models\Issue::create(['volume_id' => $vol->id, 'number' => $number, 'title' => ['ar' => "العدد $number", 'en' => "Issue $number"], 'is_published' => true]);
}

function journalArticle(Models\Issue $issue, string $slug, array $extra = []): Models\Article
{
    return Models\Article::create($extra + [
        'issue_id' => $issue->id,
        'type' => ArticleType::FieldResearch,
        'title' => ['ar' => "بحث $slug", 'en' => "Study $slug"],
        'slug' => $slug,
        'authors' => [['name' => ['ar' => 'فاطمة العلي', 'en' => 'Fatima Al-Ali'], 'affiliation' => ['ar' => 'جامعة الكويت', 'en' => 'Kuwait University']]],
    ]);
}

test('every journal screen opens', function (string $uri) {
    $this->get("/admin/$uri")->assertOk();
})->with([
    'website settings' => 'jac/site-settings',
    'homepage' => 'jac/homepage',
    'volumes' => 'volumes', 'create volume' => 'volumes/create',
    'issues' => 'issues', 'create issue' => 'issues/create',
    'articles' => 'articles', 'create article' => 'articles/create',
    'editorial board' => 'editorial-members', 'create member' => 'editorial-members/create',
    'journal news' => 'journal-news', 'create journal news' => 'journal-news/create',
    'videos' => 'videos', 'create video' => 'videos/create',
    'awards' => 'awards', 'create award' => 'awards/create',
    'prices' => 'subscription-prices',
]);

test('the price grid has no create page', function () {
    $this->get('/admin/subscription-prices/create')->assertNotFound();
});

test('the journal seeder copies prices and the editorial board once', function () {
    $this->seed(JournalContentSeeder::class);
    $this->seed(JournalContentSeeder::class);

    expect(Models\SubscriptionPrice::count())->toBe(9)
        ->and(Models\SubscriptionPrice::where(['plan' => SubscriptionPlan::YearlyInstitution, 'region' => SubscriptionRegion::Other])->first())
        ->amount->toBe('60.000')->currency->toBe('USD')
        ->and(Models\EditorialMember::count())->toBe(29)
        ->and(Models\EditorialMember::where('is_deceased', true)->count())->toBe(5);
});

test('prices are edited directly in the table', function () {
    $this->seed(JournalContentSeeder::class);
    $price = Models\SubscriptionPrice::where(['plan' => SubscriptionPlan::SingleIssue, 'region' => SubscriptionRegion::Kuwait])->first();

    Livewire::test(ListSubscriptionPrices::class)
        ->call('updateTableColumnState', 'amount', (string) $price->getKey(), '1.500');

    expect($price->refresh()->amount)->toBe('1.500');
});

test('only one issue is current at a time', function () {
    $old = journalIssue(27, 104);
    $old->update(['is_current' => true]);
    $new = journalIssue(28, 108);
    $new->update(['is_current' => true]);

    expect($old->refresh()->is_current)->toBeFalse()
        ->and($new->refresh()->is_current)->toBeTrue();
});

test('an issue lists its own articles on its edit page', function () {
    $issue = journalIssue();
    $mine = journalArticle($issue, 'mine');
    $other = journalArticle(journalIssue(28, 107), 'other');

    Livewire::test(ArticlesRelationManager::class, ['ownerRecord' => $issue, 'pageClass' => EditIssue::class])
        ->assertCanSeeTableRecords([$mine])
        ->assertCanNotSeeTableRecords([$other]);
});

test('adding an article from an issue preselects that issue', function () {
    $issue = journalIssue();

    Livewire::withQueryParams(['issue' => $issue->id])
        ->test(CreateArticle::class)
        ->assertSchemaStateSet(['issue_id' => $issue->id]);
});

test('articles save authors in both languages', function () {
    $issue = journalIssue();

    Livewire::test(CreateArticle::class)
        ->fillForm([
            'issue_id' => $issue->id,
            'title' => ['ar' => 'اللعب والتكيف', 'en' => 'Play and Adjustment'],
            'slug' => 'play-and-adjustment',
            'type' => ArticleType::FieldResearch->value,
            'language' => 'ar',
            'authors' => [['name' => ['ar' => 'قاسم الصراف', 'en' => 'Qasem Al-Sarraf'], 'affiliation' => ['ar' => '', 'en' => '']]],
            'page_from' => 11,
            'page_to' => 42,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $article = Models\Article::firstWhere('slug', 'play-and-adjustment');

    expect($article->authorNames('en'))->toBe('Qasem Al-Sarraf')
        ->and($article->authorNames('ar'))->toBe('قاسم الصراف')
        ->and($article->pages())->toBe('11–42');
});

test('last page cannot come before first page', function () {
    Livewire::test(CreateArticle::class)
        ->fillForm(['issue_id' => journalIssue()->id, 'title' => ['ar' => 'ب', 'en' => 'B'], 'slug' => 'b', 'page_from' => 20, 'page_to' => 5])
        ->call('create')
        ->assertHasFormErrors(['page_to']);
});

test('articles filter by volume', function () {
    $in28 = journalArticle(journalIssue(28, 108), 'in-28');
    $in27 = journalArticle(journalIssue(27, 104), 'in-27');

    Livewire::test(ListArticles::class)
        ->filterTable('volume', $in28->issue->volume_id)
        ->assertCanSeeTableRecords([$in28])
        ->assertCanNotSeeTableRecords([$in27]);
});

test('videos need a YouTube link', function () {
    Livewire::test(CreateVideo::class)
        ->fillForm(['title' => ['ar' => 'فيديو', 'en' => 'Video'], 'youtube_url' => 'https://vimeo.com/123'])
        ->call('create')
        ->assertHasFormErrors(['youtube_url']);

    $video = new Models\Video(['youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ']);
    expect($video->thumbnailUrl())->toBe('https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg');
});

test('journal homepage slides are kept apart from KSAAC slides', function () {
    Storage::fake('public');

    Livewire::test(CreateHeroSlide::class)
        ->fillForm(['site' => Site::Jac, 'title' => ['ar' => 'شريحة', 'en' => 'Slide'], 'image' => UploadedFile::fake()->image('slide.jpg')])
        ->call('create')
        ->assertHasNoFormErrors();

    $jac = Models\HeroSlide::sole();
    $ksaac = Models\HeroSlide::create(['title' => ['ar' => 'ك', 'en' => 'K']]);

    expect($jac->site)->toBe(Site::Jac)->and($ksaac->refresh()->site)->toBe(Site::Ksaac);

    Livewire::test(ListHeroSlides::class)
        ->filterTable('site', Site::Jac->value)
        ->assertCanSeeTableRecords([$jac])
        ->assertCanNotSeeTableRecords([$ksaac]);
});

test('a hero slide can carry a background video behind its cover image', function () {
    Storage::fake('public');
    $form = ['title' => ['ar' => 'شريحة', 'en' => 'Slide'], 'image' => UploadedFile::fake()->image('cover.jpg')];

    Livewire::test(CreateHeroSlide::class)
        ->fillForm($form + ['video' => UploadedFile::fake()->create('clip.gif', 100, 'image/gif')])
        ->call('create')
        ->assertHasFormErrors(['video']);

    Livewire::test(CreateHeroSlide::class)
        ->fillForm($form + ['video' => UploadedFile::fake()->create('clip.mp4', 2000, 'video/mp4')])
        ->call('create')
        ->assertHasNoFormErrors();

    $slide = Models\HeroSlide::sole();
    expect($slide->getFirstMedia('video'))->not->toBeNull()
        ->and($slide->getFirstMedia('image'))->not->toBeNull();
});

test('awards save with an image and a sensible year', function () {
    Storage::fake('public');
    $form = ['title' => ['ar' => 'جائزة', 'en' => 'Award'], 'image' => UploadedFile::fake()->image('award.png')];

    Livewire::test(CreateAward::class)->fillForm($form + ['year' => 99])->call('create')->assertHasFormErrors(['year']);
    Livewire::test(CreateAward::class)->fillForm($form + ['year' => 2015])->call('create')->assertHasNoFormErrors();

    expect(Models\Award::sole()->getFirstMedia('image'))->not->toBeNull();
});

test('journal settings save bank accounts', function () {
    config(['app.jac_subscriptions' => true]);

    Livewire::test(JacSite::class)
        ->fillForm(['bank_accounts' => [['currency' => 'KWD', 'account_number' => '123', 'swift' => 'COMBKWKW', 'iban' => 'KW00']]])
        ->call('save')
        ->assertHasNoErrors();

    expect(app(JacSettings::class)->refresh()->bank_accounts)->toHaveCount(1)
        ->and(setting('jac.bank_accounts.0.account_number'))->toBe('123');
});

test('the journal homepage saves its copy and section order without touching other settings', function () {
    $sections = collect(app(JacSettings::class)->home_sections)->keyBy('key');
    $board = ['visible' => true, 'subtitle' => ['ar' => 'مقدمة', 'en' => 'Intro']] + $sections['board'];
    $videos = ['visible' => false] + $sections['videos'];
    $order = [$board, $videos, ...$sections->except(['board', 'videos'])->values()];

    Livewire::test(JacHomepage::class)
        ->fillForm([
            'home_sections' => $order,
            'home_about_title' => ['ar' => 'عنوان جديد', 'en' => 'New title'],
            'home_about_aims' => ['ar' => "هدف\nهدف آخر", 'en' => "Aim\nAnother aim"],
            'home_researchers_video_url' => '',
        ])
        ->call('save')
        ->assertHasNoErrors();

    $settings = app(JacSettings::class)->refresh();
    expect($settings->home_about_title['en'])->toBe('New title')
        ->and($settings->home_about_aims['ar'])->toBe("هدف\nهدف آخر")
        ->and($settings->home_researchers_video_url)->toBeNull()
        ->and(collect($settings->home_sections)->pluck('key')->take(2)->all())->toBe(['board', 'videos'])
        ->and($settings->home_sections[0]['subtitle']['ar'])->toBe('مقدمة')
        ->and($settings->home_sections[1]['visible'])->toBeFalse()
        // Saved by the other settings page; this one must leave it alone.
        ->and($settings->footer_columns)->toHaveCount(2);
});

test('journal settings save the header, footer and sidebars', function () {
    Livewire::test(JacSite::class)
        ->fillForm([
            'website_url' => 'https://jac.example.org',
            'header_cta_label' => ['ar' => 'أرسل', 'en' => 'Send'],
            'footer_columns' => [['title' => ['ar' => 'روابط', 'en' => 'Links'], 'links' => [['label' => ['ar' => 'عن', 'en' => 'About'], 'url' => '/about']]]],
            'sidebars.news' => ['researchers'],
        ])
        ->call('save')
        ->assertHasNoErrors();

    $settings = app(JacSettings::class)->refresh();
    expect($settings->websiteUrl())->toBe('https://jac.example.org')
        ->and($settings->header_cta_label['en'])->toBe('Send')
        ->and($settings->footer_columns)->toHaveCount(1)
        ->and($settings->sidebars['news'])->toBe(['researchers'])
        ->and($settings->sidebars['submit'])->toBe(['correspondence', 'video', 'useful_links'])
        ->and($settings->home_about_title)->not->toBeEmpty();
});

test('the JAC group links to the journal website', function () {
    $this->get('/admin')->assertSee(app(JacSettings::class)->websiteUrl(), false);
});

test('the JAC seeder adds the design menu once', function () {
    $this->seed(Database\Seeders\JacContentSeeder::class);
    $this->seed(Database\Seeders\JacContentSeeder::class);

    $top = Models\MenuItem::where('site', Site::Jac)->whereNull('parent_id')->orderBy('sort')->get();
    expect($top)->toHaveCount(7)
        ->and($top[1]->getTranslation('label', 'en'))->toBe('About')
        ->and($top[1]->children->pluck('icon')->all())->toBe(['info', 'users', 'doc'])
        ->and(Models\MenuItem::where('site', Site::Jac)->count())->toBe(15);
});

test('every journal exporter renders a pdf', function (string $exporter, Closure $make) {
    $make();

    $response = TableExports::pdf($exporter, $exporter::getModel()::all());
    ob_start();
    $response->sendContent();

    expect(ob_get_clean())->toStartWith('%PDF');
})->with([
    'volumes' => [Exports\VolumeExporter::class, fn () => journalIssue()],
    'issues' => [Exports\IssueExporter::class, fn () => journalIssue()],
    'articles' => [Exports\ArticleExporter::class, fn () => journalArticle(journalIssue(), 'a')],
    'board' => [Exports\EditorialMemberExporter::class, fn () => test()->seed(JournalContentSeeder::class)],
    'news' => [Exports\JournalNewsExporter::class, fn () => Models\JournalNews::create(['title' => ['ar' => 'خبر', 'en' => 'News'], 'slug' => 'n', 'published_at' => now()])],
    'videos' => [Exports\VideoExporter::class, fn () => Models\Video::create(['title' => ['ar' => 'فيديو', 'en' => 'Video'], 'youtube_url' => 'https://youtu.be/dQw4w9WgXcQ'])],
    'awards' => [Exports\AwardExporter::class, fn () => Models\Award::create(['title' => ['ar' => 'جائزة', 'en' => 'Award'], 'year' => 2015])],
    'prices' => [Exports\SubscriptionPriceExporter::class, fn () => test()->seed(JournalContentSeeder::class)],
]);

test('a name filled only in Arabic still shows in the English admin', function () {
    app()->setLocale('en');
    $member = Models\EditorialMember::create(['group' => 'trustees', 'name' => ['ar' => 'سعاد الصباح', 'en' => '']]);

    expect($member->name)->toBe('سعاد الصباح');
});

test('editorial board lists trustees, then advisory, then editorial', function () {
    $this->seed(JournalContentSeeder::class);

    $groups = Livewire::test(ListEditorialMembers::class)
        ->instance()->getFilteredSortedTableQuery()->get()->pluck('group')->map->value->unique()->values()->all();

    expect($groups)->toBe(['trustees', 'advisory', 'editorial']);
});

test('english author names use an english comma', function () {
    $article = new Models\Article(['authors' => [['name' => ['en' => 'A']], ['name' => ['en' => 'B']]]]);

    expect($article->authorNames('en'))->toBe('A, B');
});
