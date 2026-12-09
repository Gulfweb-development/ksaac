<?php

use App\Enums\Site;
use App\Filament\Pages\Analytics;
use App\Filament\Pages\Dashboard;
use App\Filament\Resources\Downloads\Pages\ListDownloads;
use App\Filament\Resources\PageViews\Pages\ListPageViews;
use App\Filament\Widgets;
use App\Models\Article;
use App\Models\Download;
use App\Models\Issue;
use App\Models\PageView;
use App\Models\Partner;
use App\Models\Volume;
use App\Settings\AnalyticsSettings;
use App\Support\AnalyticsData;
use App\Support\AnalyticsReport;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

const BROWSER = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 Safari/604.1';

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

function liveData(): void
{
    $settings = app(AnalyticsSettings::class);
    $settings->demo_mode = false;
    $settings->save();
}

test('public page views are counted per site without storing the ip', function () {
    $this->withHeaders(['User-Agent' => BROWSER, 'Referer' => 'https://www.google.com/search'])->get('/')->assertOk();
    $this->withHeaders(['User-Agent' => BROWSER])->get('http://jac-kw.org/')->assertOk();

    expect(PageView::count())->toBe(2)
        ->and(PageView::first())
        ->site->toBe(Site::Ksaac)
        ->path->toBe('/')
        ->referrer_host->toBe('google.com')
        ->device->toBe('mobile')
        ->visitor->toHaveLength(64)->not->toContain('127.0.0.1')
        ->and(PageView::latest('id')->first()->site)->toBe(Site::Jac);
});

test('bots and admin pages are not counted', function () {
    $this->withHeaders(['User-Agent' => 'Googlebot/2.1 (+http://www.google.com/bot.html)'])->get('/')->assertOk();
    $this->withHeaders(['User-Agent' => BROWSER])->get('/admin/login');

    expect(PageView::count())->toBe(0);
});

test('downloads are counted and served', function () {
    Storage::fake('public');
    $partner = Partner::create(['name' => ['ar' => 'شريك', 'en' => 'Partner'], 'is_active' => true]);
    $media = $partner->addMedia(UploadedFile::fake()->create('brochure.pdf', 20, 'application/pdf'))->toMediaCollection('logo');

    $this->withHeaders(['User-Agent' => BROWSER])->get(route('download', $media))->assertOk();

    expect(Download::sole())
        ->file_name->toBe('brochure.pdf')
        ->model_type->toBe('Partner')
        ->media_id->toBe($media->id);
});

test('private current-issue pdfs stay locked while subscriptions are on', function () {
    Storage::fake('local');
    $volume = Volume::create(['number' => 1, 'title' => ['ar' => 'م1', 'en' => 'V1']]);
    $issue = Issue::create(['volume_id' => $volume->id, 'number' => 7, 'title' => ['ar' => 'ع7', 'en' => 'I7'], 'is_current' => true, 'is_published' => true]);
    $article = Article::create(['issue_id' => $issue->id, 'type' => 'field_research', 'title' => ['ar' => 'بحث', 'en' => 'Paper'], 'slug' => 'paper', 'is_published' => true]);
    $media = $article->addMedia(UploadedFile::fake()->create('paper.pdf', 20, 'application/pdf'))->toMediaCollection('file');

    config(['app.jac_subscriptions' => true]);
    $this->get(route('download', $media))->assertNotFound();

    config(['app.jac_subscriptions' => false]);
    $this->withHeaders(['User-Agent' => BROWSER])->get(route('download', $media))->assertOk();

    expect(Download::count())->toBe(1);
});

test('live analytics totals, series and change come from tracked rows', function () {
    liveData();
    $this->travelTo(now()->startOfDay()->addHours(12));
    PageView::insert([
        ['site' => 'ksaac', 'path' => '/', 'device' => 'mobile', 'visitor' => str_repeat('a', 64), 'created_at' => now()],
        ['site' => 'ksaac', 'path' => '/about', 'device' => 'mobile', 'visitor' => str_repeat('a', 64), 'created_at' => now()],
        ['site' => 'jac', 'path' => '/jac', 'device' => 'desktop', 'visitor' => str_repeat('b', 64), 'created_at' => now()->subDay()],
        ['site' => 'ksaac', 'path' => '/', 'device' => 'mobile', 'visitor' => str_repeat('c', 64), 'created_at' => now()->subDays(40)],
    ]);

    $all = AnalyticsData::fromFilters(['days' => 30]);
    $ksaac = AnalyticsData::fromFilters(['days' => 30, 'site' => 'ksaac']);

    expect($all->total('views'))->toBe(3)
        ->and($all->total('visitors'))->toBe(2)
        ->and(array_sum($all->series('views')))->toBe(3)
        ->and($all->series('views'))->toHaveCount(30)
        ->and($ksaac->total('views'))->toBe(2)
        ->and($ksaac->topPages())->toEqual(['/' => 1, '/about' => 1])
        ->and($all->previous()->total('views'))->toBe(1)
        ->and(AnalyticsData::change(3, 1))->toBe(200.0)
        ->and(AnalyticsData::change(3, 0))->toBeNull()
        ->and($ksaac->submissionsByStatus())->toBe([]);
});

test('demo data is stable per day and consistent across sites', function () {
    $both = AnalyticsData::fromFilters(['days' => 7]);
    $ksaac = AnalyticsData::fromFilters(['days' => 7, 'site' => 'ksaac']);
    $jac = AnalyticsData::fromFilters(['days' => 7, 'site' => 'jac']);

    expect($both->demo)->toBeTrue()
        ->and($both->total('views'))->toBeGreaterThan(0)
        ->and($both->total('views'))->toBe($ksaac->total('views') + $jac->total('views'))
        ->and(AnalyticsData::fromFilters(['days' => 7])->series('visitors'))->toBe($both->series('visitors'))
        ->and($both->topPages())->not->toBeEmpty()
        ->and(array_sum($both->devices()))->toBeGreaterThan(0);
});

test('dashboard and every widget render in demo and live mode', function (bool $demo) {
    $this->actingAs(superAdmin(), 'admin');
    if (! $demo) {
        liveData();
    }

    $this->get('/admin')->assertOk()->assertSee($demo ? 'Sample data' : 'Traffic', false);

    foreach ([Widgets\AnalyticsOverview::class, Widgets\TrafficChart::class, Widgets\DevicesChart::class, Widgets\TopPages::class,
        Widgets\TopDownloads::class, Widgets\TrafficSources::class, Widgets\DownloadsChart::class, Widgets\SubmissionsChart::class] as $widget) {
        Livewire::test($widget, ['pageFilters' => ['site' => 'jac', 'days' => 7]])->assertOk();
    }
})->with(['demo' => true, 'live' => false]);

test('analytics report downloads as pdf and excel', function () {
    $this->actingAs(superAdmin(), 'admin');
    $report = new AnalyticsReport(AnalyticsData::fromFilters(['days' => 7]));

    ob_start();
    $report->pdf()->sendContent();
    expect(ob_get_clean())->toStartWith('%PDF');

    ob_start();
    $report->xlsx()->sendContent();
    expect(ob_get_clean())->toStartWith('PK');

    Livewire::test(Dashboard::class)->callAction('reportExcel')->assertFileDownloaded();
});

test('analytics settings save the ga4 tag, which renders on public pages', function () {
    $this->actingAs(superAdmin(), 'admin');

    expect(Blade::render('<x-ga4 />'))->not->toContain('gtag');

    Livewire::test(Analytics::class)
        ->fillForm(['demo_mode' => false, 'ga4_enabled' => true, 'ga4_measurement_id' => 'not-an-id'])
        ->call('save')
        ->assertHasFormErrors(['ga4_measurement_id']);

    Livewire::test(Analytics::class)
        ->fillForm(['demo_mode' => false, 'ga4_enabled' => true, 'ga4_measurement_id' => 'G-ABC123XYZ'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(AnalyticsSettings::class)->refresh()->demo_mode)->toBeFalse()
        ->and(Blade::render('<x-ga4 />'))->toContain('G-ABC123XYZ');
});

test('ga4 data api key is validated, stored encrypted and never sent back to the form', function () {
    $this->actingAs(superAdmin(), 'admin');
    $key = json_encode(['type' => 'service_account', 'client_email' => 'ga@demo.iam.gserviceaccount.com', 'private_key' => '-----BEGIN PRIVATE KEY-----x']);

    Livewire::test(Analytics::class)
        ->fillForm(['ga4_property_id' => 'abc', 'ga4_credentials' => '{"type":"user"}'])
        ->call('save')
        ->assertHasFormErrors(['ga4_property_id', 'ga4_credentials']);

    Livewire::test(Analytics::class)
        ->fillForm(['ga4_stream_id' => '16478510574', 'ga4_property_id' => '567361691', 'ga4_credentials' => $key])
        ->call('save')
        ->assertHasNoFormErrors();

    $settings = app(AnalyticsSettings::class)->refresh();
    expect($settings->ga4_credentials)->toBe($key)
        ->and($settings->ga4_property_id)->toBe('567361691')
        ->and(DB::table('settings')->where('name', 'ga4_credentials')->value('payload'))->not->toContain('client_email');

    // Saving again with the key field left empty keeps the stored key.
    Livewire::test(Analytics::class)
        ->assertFormSet(['ga4_credentials' => null])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(AnalyticsSettings::class)->refresh()->ga4_credentials)->toBe($key);
});

test('google analytics widget reads ga4 totals with a signed service-account token', function () {
    $this->actingAs(superAdmin(), 'admin');
    expect(Widgets\GoogleAnalyticsOverview::canView())->toBeFalse();

    $privateKey = file_get_contents(base_path('tests/Fixtures/ga4-test-key.pem')); // throwaway key, test only
    $settings = app(AnalyticsSettings::class);
    $settings->ga4_property_id = '567361691';
    $settings->ga4_credentials = json_encode(['type' => 'service_account', 'client_email' => 'ga@demo.iam.gserviceaccount.com', 'private_key' => $privateKey]);
    $settings->save();

    $metrics = fn (...$v) => array_map(fn ($x) => ['value' => (string) $x], $v);
    Http::fake([
        'oauth2.googleapis.com/*' => Http::response(['access_token' => 'tok', 'expires_in' => 3600]),
        'analyticsdata.googleapis.com/*' => Http::response(['rows' => [
            ['dimensionValues' => [['value' => 'current']], 'metricValues' => $metrics(1200, 1500, 4321, 95)],
            ['dimensionValues' => [['value' => 'previous']], 'metricValues' => $metrics(1000, 1400, 4000, 80)],
        ]]),
    ]);

    expect(Widgets\GoogleAnalyticsOverview::canView())->toBeTrue();
    Livewire::test(Widgets\GoogleAnalyticsOverview::class, ['pageFilters' => ['days' => 30, 'site' => 'jac']])
        ->assertSee('4,321')->assertSee('1:35')->assertSee('+18.8%');

    Http::assertSent(fn ($r) => str_contains($r->url(), 'properties/567361691:runReport')
        && $r->hasHeader('Authorization', 'Bearer tok')
        && $r['dimensionFilter']['filter']['fieldName'] === 'fullPageUrl');
    Http::assertSent(fn ($r) => str_contains($r->url(), 'oauth2') && count(explode('.', $r['assertion'])) === 3);
});

test('google analytics widget shows a notice instead of failing when the api errors', function () {
    $this->actingAs(superAdmin(), 'admin');
    $privateKey = file_get_contents(base_path('tests/Fixtures/ga4-test-key.pem')); // throwaway key, test only
    $settings = app(AnalyticsSettings::class);
    $settings->ga4_property_id = '1';
    $settings->ga4_credentials = json_encode(['type' => 'service_account', 'client_email' => 'x@y.z', 'private_key' => $privateKey]);
    $settings->save();
    Http::fake(['*' => Http::response(['error' => 'invalid_grant'], 400)]);

    Livewire::test(Widgets\GoogleAnalyticsOverview::class, ['pageFilters' => ['days' => 7]])->assertSee('Unavailable');
});

test('visit and download logs list rows', function () {
    $this->actingAs(superAdmin(), 'admin');
    PageView::create(['site' => 'jac', 'path' => '/jac/archive', 'device' => 'desktop', 'visitor' => str_repeat('a', 64)]);
    Download::create(['site' => 'ksaac', 'file_name' => 'report.pdf', 'device' => 'mobile', 'visitor' => str_repeat('a', 64)]);

    $this->get('/admin/reports/visits')->assertOk();
    $this->get('/admin/reports/downloads')->assertOk();
    Livewire::test(ListPageViews::class)->assertCanSeeTableRecords(PageView::all())->assertSee('/jac/archive');
    Livewire::test(ListDownloads::class)->assertCanSeeTableRecords(Download::all());
});
