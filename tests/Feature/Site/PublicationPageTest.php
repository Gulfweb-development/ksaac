<?php

use App\Models\Publication;
use App\Models\PublicationCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

function makePublication(string $slug, array $attributes = []): Publication
{
    return Publication::create([
        'title' => ['ar' => "كتاب {$slug}", 'en' => "Book {$slug}"],
        'slug' => $slug,
        'is_published' => true,
        ...$attributes,
    ]);
}

function makeCategory(string $slug, int $sort = 1): PublicationCategory
{
    return PublicationCategory::create(['name' => ['ar' => "تصنيف {$slug}", 'en' => "Series {$slug}"], 'slug' => $slug, 'sort' => $sort]);
}

it('lists published publications in both languages with category counts', function () {
    $yearbook = makeCategory('yearbook');
    makeCategory('empty', 2);
    makePublication('peace', ['publication_category_id' => $yearbook->id, 'author' => ['ar' => 'الجمعية', 'en' => 'The Society'], 'year' => 1996]);
    makePublication('draft', ['publication_category_id' => $yearbook->id, 'is_published' => false]);

    $this->get('/publications')->assertOk()
        ->assertSee(['كتاب peace', 'الجمعية', '1996', 'تصنيف yearbook', 'عرض 1 إصدارات', 'href="'.url('publications/peace').'"'], false)
        ->assertSee('<span>تصنيف yearbook</span><span class="n">1</span>', false)
        ->assertSee('<span>تصنيف empty</span><span class="n">0</span>', false)
        ->assertDontSee('كتاب draft');

    $this->get('/en/publications')->assertOk()
        ->assertSee(['Book peace', 'The Society', 'Series yearbook', 'href="'.url('en/publications/peace').'"'], false)
        ->assertDontSee('Book draft');
});

it('filters by category, searches title or author and sorts', function () {
    $yearbook = makeCategory('yearbook');
    makePublication('old', ['publication_category_id' => $yearbook->id, 'year' => 1990, 'title' => ['ar' => 'ب كتاب قديم', 'en' => 'Beta old']]);
    makePublication('new', ['year' => 2022, 'title' => ['ar' => 'أ كتاب جديد', 'en' => 'Alpha new'], 'author' => ['ar' => 'نعمان الموسوي', 'en' => 'Noman Al-Mousawi']]);
    makePublication('undated', ['title' => ['ar' => 'ج بلا سنة', 'en' => 'Gamma undated']]);

    $this->get('/en/publications?category=yearbook')->assertOk()
        ->assertSee(['Beta old', 'Clear filters'])
        ->assertDontSee('Alpha new');

    $this->get('/en/publications?q=mousawi')->assertOk()->assertSee('Alpha new')->assertDontSee('Beta old');
    $this->get('/publications?q='.urlencode('الموسوى'))->assertOk()->assertSee('أ كتاب جديد')->assertDontSee('ب كتاب قديم');

    $this->get('/en/publications')->assertSeeInOrder(['Alpha new', 'Beta old', 'Gamma undated']);
    $this->get('/en/publications?sort=oldest')->assertSeeInOrder(['Beta old', 'Alpha new', 'Gamma undated']);
    $this->get('/en/publications?sort=title')->assertSeeInOrder(['Alpha new', 'Beta old', 'Gamma undated']);

    $this->get('/en/publications?q=nothing-matches')->assertOk()->assertSee(['No publications to show here', 'Show all publications']);
});

it('paginates publications and keeps the filters in the page links', function () {
    foreach (range(1, 13) as $year) {
        makePublication("book-{$year}", ['year' => 2000 + $year]);
    }

    $this->get('/en/publications?sort=oldest')->assertOk()
        ->assertSee(['Book book-1', 'Book book-12', 'Showing 13 publications'])
        ->assertDontSee('Book book-13')
        ->assertSee('href="'.url('en/publications?sort=oldest&amp;page=2').'"', false);

    $this->get('/en/publications?sort=oldest&page=2')->assertOk()->assertSee('Book book-13');
});

it('shows a publication with its facts, description and related books', function () {
    $yearbook = makeCategory('yearbook');
    makePublication('book', [
        'publication_category_id' => $yearbook->id,
        'author' => ['ar' => 'فادية حطيط'],
        'year' => 2021,
        'description' => ['ar' => '<p>ملخص الكتاب</p><script>alert(1)</script>', 'en' => '<p></p>'],
    ]);
    makePublication('sibling', ['publication_category_id' => $yearbook->id]);
    makePublication('other');

    $this->get('/publications/book')->assertOk()
        ->assertSee(['كتاب book', 'فادية حطيط', '2021', 'تصنيف yearbook', '<p>ملخص الكتاب</p>', 'كتاب sibling'], false)
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('كتاب other');

    // Empty English editor falls back to the Arabic description; the page title comes from x-seo.
    $this->get('/en/publications/book')->assertOk()
        ->assertSee(['<title>Book book', '<p>ملخص الكتاب</p>'], false);
});

it('links the order button to the purchase link, else to the purchase form for that book', function () {
    $store = makePublication('store', ['purchase_url' => 'https://store.example.com/book']);
    $form = makePublication('form');

    $this->get('/en/publications/store')->assertOk()->assertSee('href="https://store.example.com/book"', false);
    $this->get('/en/publications/form')->assertOk()->assertSee('href="'.url('en/purchase').'?book='.$form->id.'"', false);
    $this->get('/en/publications')->assertOk()
        ->assertSee(['href="https://store.example.com/book"', 'href="'.url('en/purchase').'?book='.$form->id.'"'], false);
});

it('offers the sort options as links that keep the search', function () {
    makePublication('book');

    $this->get('/en/publications?q=book&sort=title')->assertOk()
        ->assertSee('<button type="button" class="fsort-btn" aria-haspopup="true">Title (A–Z)', false)
        ->assertSee('href="'.url('en/publications?q=book&amp;sort=oldest').'"', false);
});

it('returns 404 for unknown and unpublished publications', function (string $slug) {
    makePublication('draft', ['is_published' => false]);

    $this->get("/publications/{$slug}")->assertNotFound();
    $this->get("/en/publications/{$slug}")->assertNotFound();
})->with(['missing', 'draft']);
