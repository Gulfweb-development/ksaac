<?php

use App\Enums\Site;
use App\Models\BoardMember;
use App\Models\Page;
use App\Settings\KsaacSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->withoutVite());

it('shows the about page from the admin page with live counts in both languages, 404 when unpublished', function () {
    $page = Page::create([
        'site' => Site::Ksaac, 'slug' => 'about', 'is_published' => true,
        'title' => ['ar' => 'عن الجمعية', 'en' => 'About the Society'],
        'meta_description' => ['ar' => 'جمعية نفع عام', 'en' => 'A public-benefit society'],
        'content' => ['ar' => '<p>أنشئت الجمعية عام 1980</p>', 'en' => '<p>Founded in 1980</p>'],
    ]);
    BoardMember::create(['name' => ['ar' => 'عضو'], 'is_active' => true]);
    BoardMember::create(['name' => ['ar' => 'مخفي'], 'is_active' => false]);

    $this->get('/about')->assertOk()
        ->assertSee(['عن الجمعية', 'جمعية نفع عام', 'أنشئت الجمعية عام 1980', 'أعضاء مجلس الإدارة', 'href="'.url('board').'"', 'href="'.url('assembly').'"'], false)
        ->assertSeeInOrder(['<b>1</b>', 'أعضاء مجلس الإدارة', '<b>20</b>', 'عضواً في الجمعية العمومية'], false);

    $this->get('/en/about')->assertOk()
        ->assertSee(['About the Society', 'A public-benefit society', 'Founded in 1980', 'href="'.url('en/board').'"'], false);

    $page->update(['is_published' => false]);
    $this->get('/about')->assertNotFound();
});

it('lists active board members in order, full cards with folded biography and compact cards', function () {
    BoardMember::create(['name' => ['ar' => 'الرئيس', 'en' => 'The Chair'], 'position' => ['ar' => 'رئيس مجلس الإدارة', 'en' => 'Chair'], 'summary' => ['ar' => 'ملخص الرئيس'], 'bio' => ['ar' => "مدير الجامعة 1\nنقطة 2\n\nنقطة 3\nنقطة 4\nنقطة 5\nنقطة 6"], 'sort' => 1]);
    BoardMember::create(['name' => ['ar' => 'عضو مختصر'], 'summary' => ['ar' => 'رجل أعمال'], 'sort' => 2]);
    BoardMember::create(['name' => ['ar' => 'عضو مخفي'], 'is_active' => false, 'sort' => 3]);

    $this->get('/board')->assertOk()
        ->assertSeeInOrder(['bmember', 'chair', 'رئيس مجلس الإدارة', 'الرئيس', 'ملخص الرئيس', '<li>مدير الجامعة 1</li>', 'نقطة 5', 'عرض السيرة الكاملة', 'نقطة 6', 'bcompact', 'عضو مختصر', 'رجل أعمال'], false)
        ->assertDontSee('عضو مخفي');

    // English falls back to Arabic where empty.
    $this->get('/en/board')->assertOk()->assertSee(['The Chair', 'Chair', 'ملخص الرئيس', 'Show full biography']);
});

it('lists general assembly members and deceased members from site settings', function () {
    $settings = app(KsaacSettings::class);
    $settings->assembly_members = [
        ['title' => ['ar' => 'الدكتور', 'en' => 'Dr.'], 'name' => ['ar' => 'حسن', 'en' => 'Hassan']],
        ['title' => ['ar' => null], 'name' => ['ar' => 'علي']],
    ];
    $settings->assembly_deceased = [['name' => ['ar' => 'جاسم'], 'year' => '2008']];
    $settings->save();

    $this->get('/assembly')->assertOk()
        ->assertSee('2 عضواً في الجمعية العمومية')
        ->assertSeeInOrder(['الدكتور', 'حسن', 'علي', 'الأعضاء الذين توفاهم الله', 'جاسم', '2008']);

    $this->get('/en/assembly')->assertOk()
        ->assertSee(['2 members of the General Assembly', 'Dr.', 'Hassan', 'علي', 'جاسم']);

    $settings->assembly_members = [];
    $settings->assembly_deceased = [];
    $settings->save();
    $this->get('/assembly')->assertOk()->assertSee('لا يوجد أعضاء بعد')->assertDontSee('الأعضاء الذين توفاهم الله');
});
