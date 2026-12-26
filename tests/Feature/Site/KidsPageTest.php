<?php

use App\Models\KidsStory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    Storage::fake('public');
});

function makeStory(string $slug, array $attributes = [], int $pages = 0): KidsStory
{
    $story = KidsStory::create([
        'title' => ['ar' => "قصة {$slug}", 'en' => "Story {$slug}"],
        'slug' => $slug,
        'is_published' => true,
        ...$attributes,
    ]);
    for ($i = 1; $i <= $pages; $i++) {
        $story->addMedia(UploadedFile::fake()->image("page-{$i}.jpg"))->toMediaCollection('pages');
    }

    return $story;
}

it('lists published stories in admin order in both languages', function () {
    makeStory('second', ['sort' => 2, 'description' => ['ar' => 'كتابة: فلان']]);
    makeStory('first', ['sort' => 1], pages: 2);
    makeStory('draft', ['is_published' => false]);

    $this->get('/kids')->assertOk()
        ->assertSeeInOrder(['قصة first', '2 صفحة', 'قصة second', 'كتابة: فلان'])
        ->assertSee(['اقرأ القصة', 'href="'.url('kids/first').'"'], false)
        ->assertDontSee('قصة draft');

    $this->get('/en/kids')->assertOk()
        ->assertSee(['Story first', '2 pages', 'Read this story', 'href="'.url('en/kids/first').'"'], false)
        ->assertDontSee('Story draft');

    // Series note always shows; its project link only when the project is published.
    $this->get('/kids')->assertSee('مشروع الكتاب الشهري للطفل')->assertDontSee('تعرّف على المشروع');
    App\Models\Project::create(['title' => ['ar' => 'الكتاب الشهري'], 'slug' => 'project-5', 'is_published' => true]);
    $this->get('/en/kids')->assertSee(['About the series', 'Learn about the project', 'href="'.url('en/projects/project-5').'"'], false);
});

it('shows a story reader with its pages and other stories, 404 for hidden or unknown', function () {
    makeStory('dalal', pages: 3);
    makeStory('saleh', pages: 1);
    makeStory('draft', ['is_published' => false]);

    $this->get('/kids/dalal')->assertOk()
        ->assertSee(['قصة dalal', 'data-reader', 'الصفحة 1 من 3', 'page-3.jpg', 'قصص أخرى', 'قصة saleh', '1 صفحة'], false)
        ->assertDontSee('قصة draft');

    $this->get('/en/kids/dalal')->assertOk()
        ->assertSee(['Story dalal', 'Page 1 of 3', 'data-count="Page :page of :total"', 'Story saleh', '1 page'], false);

    $this->get('/kids/draft')->assertNotFound();
    $this->get('/en/kids/missing')->assertNotFound();
});
