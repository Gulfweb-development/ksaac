<?php

use App\Models\Conference;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

function makeConference(string $slug, array $attributes = []): Conference
{
    return Conference::create([
        'title' => ['ar' => "مؤتمر {$slug}", 'en' => "Conference {$slug}"],
        'slug' => $slug,
        'is_published' => true,
        ...$attributes,
    ]);
}

it('lists published conferences in both languages, undated ones last', function () {
    makeConference('forum', ['starts_on' => '2018-10-24', 'venue' => ['ar' => 'فندق المارينا', 'en' => 'Marina Hotel']]);
    makeConference('workshop', ['starts_on' => '2017-10-23', 'ends_on' => '2017-10-24']);
    makeConference('archive');
    makeConference('draft', ['is_published' => false]);

    $this->get('/events')->assertOk()
        ->assertSeeInOrder(['مؤتمر forum', 'فندق المارينا', '23–24', 'مؤتمر workshop', 'من أرشيف الجمعية', 'مؤتمر archive'])
        ->assertSee(['عرض 3 فعاليات', 'href="'.url('events/forum').'"'], false)
        ->assertDontSee('مؤتمر draft');

    $this->get('/en/events')->assertOk()
        ->assertSee(['Conference forum', 'Marina Hotel', 'October', 'href="'.url('en/events/forum').'"'], false)
        ->assertDontSee('Conference draft');
});

it('searches by name or place and sorts', function () {
    makeConference('old', ['starts_on' => '2010-01-01', 'title' => ['ar' => 'ب ملتقى قديم', 'en' => 'Beta forum'], 'venue' => ['en' => 'Amman']]);
    makeConference('new', ['starts_on' => '2020-01-01', 'title' => ['ar' => 'أ مؤتمر جديد', 'en' => 'Alpha conference']]);
    makeConference('undated', ['title' => ['ar' => 'ج جائزة', 'en' => 'Gamma award']]);

    $this->get('/en/events?q=amman')->assertOk()->assertSee(['Beta forum', 'Clear search'])->assertDontSee('Alpha conference');
    $this->get('/events?q='.urlencode('الملتقى قديم'))->assertOk()->assertDontSee('أ مؤتمر جديد');

    $this->get('/en/events')->assertSeeInOrder(['Alpha conference', 'Beta forum', 'Gamma award']);
    $this->get('/en/events?sort=oldest')->assertSeeInOrder(['Beta forum', 'Alpha conference', 'Gamma award']);
    $this->get('/en/events?sort=title')->assertSeeInOrder(['Alpha conference', 'Beta forum', 'Gamma award']);

    $this->get('/en/events?q=nothing-matches')->assertOk()->assertSee(['No matching events', 'Show all events']);
});

it('shows a conference with its facts and other events, 404 for hidden or unknown', function () {
    makeConference('forum', [
        'starts_on' => '2018-10-24',
        'venue' => ['ar' => 'فندق المارينا', 'en' => 'Marina Hotel'],
        'body' => ['ar' => '<p>عن الملتقى</p><script>alert(1)</script>', 'en' => '<p>About the forum</p>'],
    ]);
    makeConference('other', ['starts_on' => '2017-10-30', 'ends_on' => '2017-11-02']);
    makeConference('draft', ['is_published' => false]);

    $this->get('/events/forum')->assertOk()
        ->assertSee(['مؤتمر forum', 'الأربعاء 24 أكتوبر 2018', 'فندق المارينا', 'عن الملتقى', 'المنظّم', 'مؤتمر other'])
        ->assertDontSee('<script>alert(1)</script>', false);

    $this->get('/en/events/forum')->assertOk()
        ->assertSee(['Conference forum', 'Wednesday 24 October 2018', 'About the forum', 'Conference other', '30 October – 2 November 2017']);

    $this->get('/events/draft')->assertNotFound();
    $this->get('/en/events/missing')->assertNotFound();
});

it('formats conference dates', function () {
    app()->setLocale('en');
    $date = fn (?string $start, ?string $end = null) => (new Conference(['starts_on' => $start, 'ends_on' => $end]))->dateText();

    expect($date(null))->toBeNull()
        ->and($date('2018-10-24'))->toBe('24 October 2018')
        ->and($date('2018-10-24', '2018-10-24'))->toBe('24 October 2018')
        ->and($date('2017-10-23', '2017-10-24'))->toBe('23–24 October 2017')
        ->and($date('2017-10-30', '2017-11-02'))->toBe('30 October – 2 November 2017')
        ->and($date('2017-12-30', '2018-01-02'))->toBe('30 December 2017 – 2 January 2018');
});
