<?php

use App\Models\Conference;
use App\Models\KidsStory;
use App\Models\News;
use App\Models\Project;
use App\Models\Publication;
use App\Models\PublicationCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();

    $category = PublicationCategory::create(['name' => ['ar' => 'أدب الأطفال', 'en' => 'Children\'s literature'], 'slug' => 'kids-lit']);
    Publication::create(['title' => ['ar' => 'القصة والطفل'], 'slug' => 'story-child', 'author' => ['ar' => 'فريال الشلبي'], 'year' => 1999, 'publication_category_id' => $category->id, 'is_published' => true]);
    Publication::create(['title' => ['ar' => 'القياس النفسي'], 'slug' => 'measure', 'author' => ['ar' => 'بدر العمر'], 'is_published' => true]);
    Publication::create(['title' => ['ar' => 'قصة مسودة'], 'slug' => 'draft', 'is_published' => false]);
    Project::create(['title' => ['ar' => 'مشروع القصة الشهرية'], 'slug' => 'project-5', 'is_published' => true]);
    News::create(['title' => ['ar' => 'خبر عن القصة'], 'slug' => 'news-1', 'is_published' => true, 'published_at' => '2020-05-01']);
    Conference::create(['title' => ['ar' => 'مؤتمر الطفولة'], 'slug' => 'conf-1', 'is_published' => true]);
    KidsStory::create(['title' => ['ar' => 'قصة جدتي'], 'slug' => 'grandma', 'is_published' => true]);
});

it('shows the catalogue size before searching', function () {
    // 2 publications + project + news + event + story (drafts not counted).
    $this->get('/library')->assertOk()->assertSee(['مركز المعلومات', 'يضم الفهرس <b>6</b> مادة', 'href="'.url('library').'?q='.urlencode('أدب الأطفال').'"'], false)
        ->assertDontSee('lib-results');
    $this->get('/en/library')->assertOk()->assertSee(['Information Center', 'The catalogue holds <b>6</b> items'], false);
});

it('quick search matches every kind, publications first, highlights and skips drafts', function () {
    $this->get('/library?q=قصة')->assertOk()
        ->assertSee('عدد النتائج ( <b>4</b> )', false)
        ->assertSeeTextInOrder(['القصة والطفل', 'كتاب', 'مشروع القصة الشهرية', 'مشروع', 'خبر عن القصة', 'خبر', 'قصة جدتي', 'قصة للأطفال'])
        ->assertSee(['<mark>قصة</mark> جدتي', 'href="'.url('kids/grandma').'"'], false)
        ->assertDontSee('قصة مسودة');

    // The publication's category counts as its subject; the news year shows.
    $this->get('/library?q=أدب')->assertSee(['القصة والطفل', '1999'])->assertDontSee('القياس النفسي');
    $this->get('/en/library?q=خبر')->assertSee(['2020', 'href="'.url('en/news/news-1').'"'], false);

    $this->get('/library?q=zzz')->assertOk()->assertSee('لا توجد نتائج مطابقة');
});

it('advanced search combines fields; author and subject only match publications', function () {
    $this->get('/library?mode=adv&author=الشلبي')->assertOk()
        ->assertSee(['القصة والطفل', 'عدد النتائج ( <b>1</b> )'], false)->assertDontSee('خبر عن القصة');

    $this->get('/library?mode=adv&subject=أدب&title=القياس')->assertSee('عدد النتائج ( <b>0</b> )', false);

    $this->get('/library?mode=adv&title=قصة')->assertSee('عدد النتائج ( <b>4</b> )', false)->assertSeeText('قصة جدتي');

    // Publisher: the society's name keeps everything (with another filter), any other publisher matches nothing.
    $this->get('/library?mode=adv&publisher=الجمعية الكويتية&title=قصة')->assertSee('عدد النتائج ( <b>4</b> )', false);
    $this->get('/library?mode=adv&publisher=دار أخرى')->assertSee('عدد النتائج ( <b>0</b> )', false);

    // Empty advanced form: no search yet.
    $this->get('/library?mode=adv')->assertOk()->assertSee(['l-subject', 'يضم الفهرس'], false);
});
