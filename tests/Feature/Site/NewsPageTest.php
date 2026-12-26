<?php

use App\Enums\Site;
use App\Models\MenuItem;
use App\Models\News;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

function makeNews(string $slug, array $attributes = []): News
{
    return News::create([
        'title' => ['ar' => "خبر {$slug}", 'en' => "Story {$slug}"],
        'slug' => $slug,
        'published_at' => now()->subDay(),
        'is_published' => true,
        ...$attributes,
    ]);
}

it('lists published news in both languages, hiding drafts and future news', function () {
    makeNews('dated', ['location' => ['ar' => 'الكويت', 'en' => 'Kuwait']]);
    makeNews('imported', ['published_at' => null]);
    makeNews('future', ['published_at' => now()->addDay()]);
    makeNews('draft', ['is_published' => false]);

    $this->get('/news')->assertOk()
        ->assertSeeInOrder(['خبر dated', 'خبر imported'])
        ->assertSee(['الكويت', 'href="'.url('news/dated').'"'], false)
        ->assertDontSee(['خبر future', 'خبر draft']);

    $this->get('/en/news')->assertOk()
        ->assertSee(['Story dated', 'Story imported', 'Kuwait', 'href="'.url('en/news/dated').'"'], false)
        ->assertDontSee(['Story future', 'Story draft']);
});

it('paginates the news list newest first', function () {
    foreach (range(1, 11) as $day) {
        makeNews("day-{$day}", ['published_at' => now()->subDays($day)]);
    }

    $this->get('/en/news')->assertOk()
        ->assertSee('Story day-9')
        ->assertDontSee('Story day-10')
        ->assertSee('href="'.url('en/news?page=2').'"', false);

    $this->get('/en/news?page=2')->assertOk()
        ->assertSeeInOrder(['Story day-10', 'Story day-11'])
        ->assertDontSee('Story day-9');
});

it('searches news in either language, case-insensitively', function () {
    makeNews('sharjah', ['title' => ['ar' => 'مؤتمر الشارقة', 'en' => 'Sharjah Publishers Conference']]);
    makeNews('kuwait', ['location' => ['ar' => 'الكويت', 'en' => 'Kuwait']]);

    $this->get('/en/news?q=publishers')->assertOk()
        ->assertSee(['Sharjah Publishers Conference', 'Showing 1 news'])
        ->assertDontSee('Story kuwait');

    $this->get('/news?q=الكويت')->assertOk()
        ->assertSee('خبر kuwait')
        ->assertDontSee('مؤتمر الشارقة');

    // Words in any order; punctuation, «», tanween and hamza forms don't block a match.
    makeNews('book', ['title' => ['ar' => 'صدر حديث كتاب بعنوان : عدالة الصورة في قصص الأطفال من ذوي الاحتياجات الخاصة']]);

    $this->get('/news?q='.urlencode('صدر حديثاً: «عدالة الصورة في قصص الأطفال من ذوي الاحتياجات الخاصة»'))->assertOk()
        ->assertSee('صدر حديث كتاب بعنوان')
        ->assertDontSee('مؤتمر الشارقة');

    $this->get('/news?q='.urlencode('الاطفال عدالة'))->assertOk()->assertSee('صدر حديث كتاب بعنوان');

    expect(News::searchText('صدر حديثاً: «عدالةُ الصورة»'))->toBe('صدر حديث عدالة الصورة');

    $this->get('/en/news?q=nothing-matches')->assertOk()
        ->assertSee(['No matching news', 'Show all news']);
});

it('filters news by year and keeps the filters in the page links', function () {
    foreach (range(1, 11) as $month) {
        makeNews("y2024-{$month}", ['published_at' => "2024-{$month}-10"]);
    }
    makeNews('y2017', ['published_at' => '2017-03-06']);
    makeNews('undated', ['published_at' => null]);

    $this->get('/en/news')->assertOk()
        ->assertSee(['href="'.url('en/news?year=2024').'"', 'href="'.url('en/news?year=2017').'"'], false);

    $this->get('/en/news?year=2017')->assertOk()
        ->assertSee('Story y2017')
        ->assertDontSee(['Story y2024-1', 'Story undated']);

    $this->get('/en/news?year=2024&q=story')->assertOk()
        ->assertSee(['Showing 11 news', 'href="'.url('en/news?year=2024&amp;q=story&amp;page=2').'"'], false)
        ->assertDontSee('Story y2017');

    // An unknown year is ignored.
    $this->get('/en/news?year=1990')->assertOk()->assertSee('Showing 13 news');
});

it('shows a news story with its neighbours and other news', function () {
    makeNews('newer', ['published_at' => now()->subDay()]);
    makeNews('story', ['published_at' => now()->subDays(2), 'body' => ['ar' => '<p>نص الخبر</p><script>alert(1)</script>', 'en' => '<p>Story body</p>']]);
    makeNews('older', ['published_at' => null]);
    MenuItem::create(['site' => Site::Ksaac, 'label' => ['ar' => 'الأخبار', 'en' => 'News'], 'url' => '/news']);

    $this->get('/news/story')->assertOk()
        ->assertSee(['خبر story', '<p>نص الخبر</p>'], false)
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSeeInOrder(['الخبر الأحدث', 'خبر newer', 'الخبر الأقدم', 'خبر older'])
        ->assertSee(['href="'.url('news').'" class="on"'], false);

    $this->get('/en/news/story')->assertOk()
        ->assertSee(['Story story', '<p>Story body</p>', '<title>Story story'], false);
});

it('falls back to the Arabic body when the English editor was left empty', function () {
    makeNews('story', ['body' => ['ar' => '<p>نص الخبر</p>', 'en' => '<p></p>']]);

    $this->get('/en/news/story')->assertOk()->assertSee('<p>نص الخبر</p>', false);
});

it('returns 404 for unknown, draft and future news', function (string $slug) {
    makeNews('draft', ['is_published' => false]);
    makeNews('future', ['published_at' => now()->addDay()]);

    $this->get("/news/{$slug}")->assertNotFound();
    $this->get("/en/news/{$slug}")->assertNotFound();
})->with(['missing', 'draft', 'future']);
