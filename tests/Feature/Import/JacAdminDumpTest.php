<?php

use App\Enums\EditorialGroup;
use App\Enums\Site;
use App\Enums\SubmissionStatus;
use App\Models\Article;
use App\Models\EditorialMember;
use App\Models\HeroSlide;
use App\Models\Issue;
use App\Models\JournalNews;
use App\Models\NewsletterSubscriber;
use App\Models\Page;
use App\Models\Submission;
use App\Models\User;
use App\Services\Import\ImportsJacAdminDump;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/** A trimmed, made-up copy of the old jac-kw.org admin dump (tests/Fixtures/import/admin); files are 1px stand-ins. */
beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
    Storage::disk('local')->put('import/jac_admin_dump.json', file_get_contents(base_path('tests/Fixtures/import/admin/jac_admin_dump.json')));
    Http::fake(fn () => Http::response(base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='), 200, ['Content-Type' => 'image/png']));
});

test('admin dump imports issues, articles, editorial bodies and pages, and re-runs cleanly', function () {
    $seeded = EditorialMember::create(['group' => EditorialGroup::Editorial, 'name' => ['ar' => 'د. حسن الإبراهيم'], 'sort' => 1, 'is_active' => true]);
    foreach (range(1, 2) as $run) {
        $this->artisan('import:live jac --only=admin,articles,editorial,admin-pages,sliders,newsletter')->assertSuccessful();
    }

    // Number 105 is listed twice; the old issue that holds articles (id 121) is the one kept.
    $issue = Issue::sole();
    $article = Article::firstWhere('slug', 'article-590');

    expect($issue->number)->toBe(105)
        ->and($issue->published_on->toDateString())->toBe('2025-09-01')
        ->and($issue->volume->number)->toBe(27)
        ->and($issue->volume->year)->toBe(2025)
        ->and($issue->getFirstMedia('cover')->getCustomProperty('source'))->toBe('https://www.jac-kw.org/images/1651.jpg')
        ->and(Article::count())->toBe(2)
        ->and($article->issue_id)->toBe($issue->id)
        ->and($article->getTranslations('title'))->toBe(['ar' => 'تأثير الإنفوجرافيك', 'en' => 'The Impact of Infographics'])
        ->and($article->authors)->toBe([['name' => ['ar' => 'أ.د. عمار صفر', 'en' => 'Prof. Ammar Safar']], ['name' => ['ar' => 'حوراء صفر', 'en' => 'Ms. Hawraa Safar']]])
        // The old range 38–10 ends before it starts; only the start page is kept.
        ->and([$article->page_from, $article->page_to])->toBe([38, null])
        ->and($article->getTranslation('abstract', 'ar'))->toContain('ملخص البحث')
        ->and(Article::firstWhere('slug', 'article-591')->language)->toBe('en')
        ->and(Article::firstWhere('slug', 'article-591')->page_to)->toBeNull()
        ->and(Article::firstWhere('slug', 'article-591')->getRawOriginal('abstract'))->toBeNull()
        ->and(EditorialMember::count())->toBe(2);

    // The seeded member keeps its cleaned name and gains the English name and role.
    $chair = $seeded->refresh();
    $late = EditorialMember::firstWhere('group', EditorialGroup::Advisory);

    expect($chair->getTranslations('name'))->toBe(['ar' => 'د. حسن الإبراهيم', 'en' => 'Dr. Hassan Al-Ebraheem'])
        ->and($chair->getTranslation('role', 'en'))->toBe('Chairman')
        ->and($late->getTranslation('name', 'ar'))->toBe('أ.د. حامد عمار')
        ->and($late->is_deceased)->toBeTrue()
        ->and($late->deceased_on->toDateString())->toBe('2014-12-03')
        ->and(Page::where('site', Site::Jac)->where('slug', 'contact')->first()->getTranslation('content', 'en'))->toContain('Kuwait')
        ->and(Page::where('site', Site::Jac)->where('slug', 'publishing-rules')->first()->getTranslation('content', 'en'))->toContain('General rules')
        ->and(Page::where('site', Site::Jac)->where('slug', 'publishing-rules')->first()->getTranslation('content', 'ar'))->toContain('href="mailto:info@jac-kw.org"')
        // The English call-for-papers body is the Arabic text again, so it is left out.
        ->and(Page::where('site', Site::Jac)->where('slug', 'call-for-papers')->first()->getTranslations('content'))->not->toHaveKey('en')
        ->and(JournalNews::firstWhere('slug', 'news-8')->getTranslation('excerpt', 'en'))->toBe('Summary')
        ->and(JournalNews::firstWhere('slug', 'news-8')->published_at->toDateString())->toBe('2018-10-24')
        ->and(HeroSlide::sole()->site)->toBe(Site::Jac)
        ->and(HeroSlide::sole()->is_active)->toBeFalse()
        ->and(NewsletterSubscriber::pluck('email')->all())->toBe(['reader@gmail.com']);
});

test('research submissions come in as an archive without bank details or old logins', function () {
    foreach (range(1, 2) as $run) {
        $this->artisan('import:live jac --only=submissions')->assertSuccessful();
    }

    $recent = Submission::firstWhere('reference', 'JAC-70443');
    $reviewed = Submission::firstWhere('reference', 'JAC-2');
    $old = Submission::firstWhere('reference', 'JAC-3');

    expect(Submission::count())->toBe(3)
        // Two submissions from the same email (different case) share one account.
        ->and(User::count())->toBe(1)
        ->and($recent->researcher->email)->toBe('author@example.org')
        ->and($recent->status)->toBe(SubmissionStatus::Received)
        ->and($recent->created_at->toDateString())->toBe('2026-12-03')
        ->and($reviewed->user_id)->toBe($recent->user_id)
        ->and($reviewed->status)->toBe(SubmissionStatus::Rejected)
        ->and($reviewed->decided_at->toDateString())->toBe('2014-06-12')
        ->and($old->status)->toBe(SubmissionStatus::Withdrawn)
        ->and($old->user_id)->toBeNull()
        ->and($old->abstract)->toBe('-')
        ->and(json_encode(Submission::all()))->not->toContain('KW00TEST');
});

test('legacy text parsers', function (string $method, array $args, mixed $expected) {
    $parsers = new class
    {
        use ImportsJacAdminDump;
    };
    $value = $parsers::$method(...$args);

    expect($value instanceof DateTimeInterface ? $value->format('Y-m-d') : $value)->toBe($expected);
})->with([
    ['monthYear', ['Apr. 1999'], '1999-04-01'],
    ['monthYear', ['December 2026'], '2026-12-01'],
    ['monthYear', ['Number 0'], null],
    ['monthYear', ['12 / 2001'], '2001-12-01'],
    ['authors', ['د. علي', 'Dr. Ali, Dr. Omar'], [['name' => ['ar' => 'د. علي', 'en' => 'Dr. Ali, Dr. Omar']]]],
    ['authors', ['', ''], null],
    ['authors', ['أ.د/ الغالى احرشاو - د/ هشام الخباش', 'Prof . Dr.\ El-Ghaly Ahrshau - Dr.\ Hesham El-Khabash'], [['name' => ['ar' => 'أ.د/ الغالى احرشاو', 'en' => 'Prof . Dr. El-Ghaly Ahrshau']], ['name' => ['ar' => 'د/ هشام الخباش', 'en' => 'Dr. Hesham El-Khabash']]]],
    ['authors', ['علي، عمر', 'Ali and Omar'], [['name' => ['ar' => 'علي', 'en' => 'Ali']], ['name' => ['ar' => 'عمر', 'en' => 'Omar']]]],
    ['authors', ['كارولين ادواردز – ليلا جاندينى', 'Caoline Edwards -Lila Gandiny'], [['name' => ['ar' => 'كارولين ادواردز', 'en' => 'Caoline Edwards']], ['name' => ['ar' => 'ليلا جاندينى', 'en' => 'Lila Gandiny']]]],
    ['authors', ['الحبيب زين الدين و عبد الإله مرتبط', 'Ahmad Al-Ali & Omar'], [['name' => ['ar' => 'الحبيب زين الدين', 'en' => 'Ahmad Al-Ali']], ['name' => ['ar' => 'عبد الإله مرتبط', 'en' => 'Omar']]]],
]);
