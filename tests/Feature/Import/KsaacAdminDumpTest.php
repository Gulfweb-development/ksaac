<?php

use App\Enums\Site;
use App\Models\BoardMember;
use App\Models\Conference;
use App\Models\HeroSlide;
use App\Models\KidsStory;
use App\Models\LibraryItem;
use App\Models\LibraryPublisher;
use App\Models\News;
use App\Models\NewsletterSubscriber;
use App\Models\Project;
use App\Models\Publication;
use App\Models\PublicationCategory;
use App\Models\PurchaseRequest;
use App\Models\Redirect;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/** A trimmed copy of the old admin dump (tests/Fixtures/import/admin); images are 1px stand-ins. */
beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');

    foreach (['ksaac_admin_dump.json', 'ksaac_publishers.json'] as $file) {
        Storage::disk('local')->put("import/{$file}", file_get_contents(base_path("tests/Fixtures/import/admin/{$file}")));
    }

    Http::fake(fn () => Http::response(base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='), 200, ['Content-Type' => 'image/png']));
});

test('admin dump fills the fields the public pages do not show', function () {
    Publication::create(['slug' => 'publication-124', 'title' => ['ar' => 'كتاب خاص'], 'author' => ['ar' => 'المؤلف: د. بدر العمر'], 'is_published' => true]);
    Conference::create(['slug' => 'conference-1', 'title' => ['ar' => 'مؤتمر أول'], 'is_published' => true]);
    Conference::create(['slug' => 'conference-2', 'title' => ['ar' => 'مؤتمر ثاني'], 'is_published' => true]);

    $this->artisan('import:live ksaac --only=admin,views')->assertSuccessful();

    $publication = Publication::firstWhere('slug', 'publication-124');
    $project = Project::firstWhere('slug', 'project-9');

    expect($publication->getTranslations('author'))->toBe(['ar' => 'د. بدر العمر', 'en' => 'Dr. Badr Al-Omar'])
        ->and($publication->pages)->toBe(28)
        ->and((float) $publication->price)->toBe(2.0)
        ->and($publication->requires_login)->toBeTrue()
        ->and($publication->is_published)->toBeFalse()
        ->and($publication->sort)->toBe(3)
        ->and($publication->views)->toBe(8129)
        ->and($publication->category->getTranslation('name', 'en'))->toBe('Studies project')
        ->and(PublicationCategory::first()->getFirstMedia('image'))->not->toBeNull()
        ->and($project->category->slug)->toBe('project-category-6')
        ->and($project->views)->toBe(6146)
        ->and(News::firstWhere('slug', 'news-8')->published_at->toDateString())->toBe('2018-10-24')
        // Conferences swap slugs onto their old ids; the old position slugs redirect.
        ->and(Conference::firstWhere('slug', 'conference-10')->getTranslation('title', 'en'))->toBe('Second conference')
        ->and(Conference::firstWhere('slug', 'conference-2')->getTranslation('title', 'ar'))->toBe('مؤتمر أول')
        ->and(Redirect::where('from_path', '/events/conference-1')->value('to_url'))->toBe('/events/conference-2');

    // The private book is unpublished, so its old address goes to its category; so does the old category page.
    $this->artisan('import:live ksaac --only=redirects')->assertSuccessful();
    $this->get('/Publication_Details.aspx?id=124')->assertRedirect(url('/publications?category=category-2'));
    $this->get('/Publications_Cat_en.aspx?id=2')->assertRedirect(url('/en/publications?category=category-2'));
});

test('story pages follow the old admin list, dropping the cover and the loading gif', function () {
    $story = KidsStory::create(['title' => ['ar' => 'جدتى دلال والالعاب'], 'is_published' => true]);
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');

    foreach (['https://ksaac.org/DXR.axd?r=1_51-qrKUd', 'https://ksaac.org/images/737.jpg', 'https://ksaac.org/images/739.jpg'] as $source) {
        $story->addMediaFromString($png)->usingFileName('page.png')->withCustomProperties(['source' => $source])->toMediaCollection('pages');
    }

    foreach (range(1, 2) as $run) {
        $this->artisan('import:live ksaac --only=admin')->assertSuccessful();
    }

    expect($story->refresh()->getMedia('pages')->map(fn ($m) => $m->getCustomProperty('source'))->all())
        ->toBe(['https://ksaac.org/images/738.jpg', 'https://ksaac.org/images/739.jpg'])
        ->and($story->sort)->toBe(4);
});

test('archive steps skip bots and re-run without duplicates', function () {
    $existing = BoardMember::create(['name' => ['ar' => 'د. بدر عثمان مال الله'], 'position' => ['ar' => 'أمين السر'], 'sort' => 1, 'is_active' => true]);
    Publication::create(['slug' => 'publication-124', 'title' => ['ar' => 'كتاب خاص'], 'is_published' => true]);

    foreach (range(1, 2) as $run) {
        $this->artisan('import:live ksaac --only=sliders,board,purchases,newsletter,library,redirects')->assertSuccessful();
    }

    $slide = HeroSlide::sole();
    $request = PurchaseRequest::sole();

    expect($slide->is_active)->toBeFalse()
        ->and($slide->site)->toBe(Site::Ksaac)
        ->and($slide->getFirstMedia('image_en'))->not->toBeNull()
        ->and(BoardMember::count())->toBe(2)
        ->and($existing->refresh()->sort)->toBe(1)
        ->and(LibraryItem::firstWhere('legacy_id', 2)->getRawOriginal('author'))->toBeNull()
        ->and(BoardMember::firstWhere('sort', 5)->getTranslation('position', 'ar'))->toBe('عضو المجلس')
        ->and($request->name)->toBe('مساعد الفارس')
        ->and($request->email)->toBe('msa@gmail.com')
        ->and($request->publication_id)->toBe(Publication::first()->id)
        ->and($request->created_at->toDateString())->toBe('2015-04-12')
        ->and(NewsletterSubscriber::pluck('email')->all())->toBe(['reader@gmail.com'])
        ->and(LibraryPublisher::count())->toBe(2)
        ->and(LibraryItem::count())->toBe(2)
        ->and(LibraryItem::firstWhere('legacy_id', 1)->getTranslation('subject', 'ar'))->toBe('الطفولة في العالم');

    $this->get('/Publication_Details.aspx?id=124')->assertRedirect(url('/publications/publication-124'));
    $this->get('/Publication_Details_en.aspx?id=124')->assertRedirect(url('/en/publications/publication-124'));
});
