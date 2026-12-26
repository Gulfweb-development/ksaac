<?php

use App\Enums\Site;
use App\Models\HeroSlide;
use App\Models\KidsStory;
use App\Models\MenuItem;
use App\Models\News;
use App\Models\NewsletterSubscriber;
use App\Models\Publication;
use App\Settings\HomepageSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

function sectionVisible(string $key, bool $visible): void
{
    $settings = app(HomepageSettings::class);
    $settings->sections = collect($settings->sections)
        ->map(fn (array $section) => $section['key'] === $key ? ['visible' => $visible] + $section : $section)
        ->all();
    $settings->save();
}

it('renders admin content on the home page in both languages', function () {
    HeroSlide::create(['site' => Site::Ksaac, 'title' => ['ar' => 'عنوان الشريحة', 'en' => 'Slide title'], 'highlight' => ['ar' => 'سطر مميز', 'en' => 'Highlight line']]);
    News::create(['title' => ['ar' => 'خبر الجمعية', 'en' => 'Society story'], 'slug' => 'society-story', 'location' => ['ar' => 'الكويت', 'en' => 'Kuwait'], 'published_at' => now()->subDay(), 'is_published' => true]);
    News::create(['title' => ['ar' => 'خبر مستقبلي', 'en' => 'Future story'], 'slug' => 'future', 'published_at' => now()->addDay(), 'is_published' => true]);
    News::create(['title' => ['ar' => 'خبر مستورد', 'en' => 'Imported story'], 'slug' => 'imported', 'is_published' => true]);
    Publication::create(['title' => ['ar' => 'كتاب جديد', 'en' => 'New book'], 'slug' => 'new-book', 'is_published' => true]);
    Publication::create(['title' => ['ar' => 'مسودة', 'en' => 'Draft book'], 'slug' => 'draft', 'is_published' => false]);
    KidsStory::create(['title' => ['ar' => 'قصة دلال'], 'slug' => 'dalal', 'is_published' => true]);
    MenuItem::create(['site' => Site::Ksaac, 'label' => ['ar' => 'المطبوعات', 'en' => 'Books'], 'url' => '/publications']);

    $this->get('/')->assertOk()
        ->assertSee(['عنوان الشريحة', 'سطر مميز', 'خبر الجمعية', 'خبر مستورد', 'الكويت', 'كتاب جديد', 'قصة دلال', 'المطبوعات'])
        ->assertSee('href="'.url('news/society-story').'"', false)
        ->assertDontSee(['خبر مستقبلي', 'مسودة']);

    $this->get('/en')->assertOk()
        ->assertSee(['Slide title', 'Society story', 'Kuwait', 'New book', 'Books'])
        ->assertSee('href="'.url('en/publications').'"', false)
        // Arabic-only story title falls back to Arabic on the English page.
        ->assertSee('قصة دلال');
});

it('hides a section turned off in the homepage settings', function () {
    News::create(['title' => ['ar' => 'خبر', 'en' => 'Visible story'], 'slug' => 'story', 'published_at' => now()->subDay(), 'is_published' => true]);

    $this->get('/en')->assertSee('Visible story');

    sectionVisible('news', false);

    $this->get('/en')->assertOk()->assertDontSee('Visible story');
});

it('renders sections in the saved order', function () {
    $settings = app(HomepageSettings::class);
    $settings->sections = collect($settings->sections)->sortByDesc(fn (array $section) => $section['key'] === 'partners')->values()->all();
    $settings->save();

    $html = $this->get('/en')->getContent();

    expect(strpos($html, 'id="newsletter"'))->toBeGreaterThan(strpos($html, 'Partners and collaborators'));
});

it('subscribes to the newsletter once per address and re-subscribes after unsubscribing', function () {
    Livewire::test('site.newsletter')
        ->set('email', 'Reader@Example.com')
        ->call('subscribe')
        ->assertHasNoErrors()
        ->assertSet('subscribed', true);

    NewsletterSubscriber::first()->update(['unsubscribed_at' => now()]);

    Livewire::test('site.newsletter')->set('email', 'reader@example.com')->call('subscribe')->assertSet('subscribed', true);

    expect(NewsletterSubscriber::count())->toBe(1)
        ->and(NewsletterSubscriber::first())
        ->email->toBe('reader@example.com')
        ->site->toBe(Site::Ksaac)
        ->unsubscribed_at->toBeNull();
});

it('rejects an invalid newsletter email', function () {
    Livewire::test('site.newsletter')
        ->set('email', 'not-an-email')
        ->call('subscribe')
        ->assertHasErrors('email')
        ->assertSet('subscribed', false);

    expect(NewsletterSubscriber::count())->toBe(0);
});
