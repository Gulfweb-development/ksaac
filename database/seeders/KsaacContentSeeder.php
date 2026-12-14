<?php

namespace Database\Seeders;

use App\Enums\Site;
use App\Enums\SocialPlatform;
use App\Models\HeroSlide;
use App\Models\MenuItem;
use App\Models\Partner;
use App\Models\SocialLink;
use App\Models\Stat;
use App\Models\WorkArea;
use App\Settings\HomepageSettings;
use Illuminate\Database\Seeder;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Storage;

/**
 * Starter KSAAC content taken from the approved homepage design (menu, stats, areas, partners, hero slides, social links, homepage photos).
 * Skips any table that already has rows, so it is safe to re-run.
 * php artisan db:seed --class=KsaacContentSeeder
 */
class KsaacContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->menu();
        $this->ordered(Stat::class, [
            ['value' => 1980, 'animate' => false, 'label' => ['ar' => 'سنة التأسيس', 'en' => 'Founded']],
            ['value' => 46, 'label' => ['ar' => 'عاماً من العطاء', 'en' => 'Years of work']],
            ['value' => 100, 'suffix' => '+', 'label' => ['ar' => 'مطبوعة', 'en' => 'Publications']],
            ['value' => 20, 'suffix' => '+', 'label' => ['ar' => 'مؤتمراً', 'en' => 'Conferences']],
            ['value' => 10, 'suffix' => '+', 'label' => ['ar' => 'مشاريع', 'en' => 'Projects']],
        ]);
        $this->ordered(WorkArea::class, [
            ['title' => ['ar' => 'البحوث والدراسات', 'en' => 'Research and studies'], 'description' => ['ar' => 'دعم البحوث الجديدة في تنمية الطفولة المبكرة والتربية.', 'en' => 'Supporting new research in early childhood development and education.']],
            ['title' => ['ar' => 'المطبوعات والنشر', 'en' => 'Publications'], 'description' => ['ar' => 'إصدار الكتب والدراسات والمواد التحليلية والتشخيصية والتقنية.', 'en' => 'Books, studies, and analytical, diagnostic and technical materials.']],
            ['title' => ['ar' => 'المؤتمرات والندوات', 'en' => 'Conferences and seminars'], 'description' => ['ar' => 'لقاءات علمية تجمع الباحثين والتربويين من العالم العربي.', 'en' => 'Scholarly meetings for researchers and educators across the Arab world.']],
            ['title' => ['ar' => 'مجلة الطفولة العربية', 'en' => 'Journal of Arab Children'], 'description' => ['ar' => 'مجلة علمية محكّمة تنشر البحوث في الطفولة والتربية.', 'en' => 'A peer-reviewed journal publishing research on childhood and education.']],
        ]);
        // Publication categories come from the old site: php artisan import:live ksaac --only=publications
        $this->partners();
        $this->heroSlides();
        $this->socialLinks();
        $this->homepageImages();
    }

    /** English key → ['ar' => …, 'en' => …] from the JSON lang files. */
    private function t(string $en): array
    {
        return ['ar' => __($en, [], 'ar'), 'en' => __($en, [], 'en')];
    }

    private function heroSlides(): void
    {
        if (HeroSlide::where('site', Site::Ksaac)->exists()) {
            return;
        }

        $slides = [
            ['conference-group.jpg', '30% center', 'Non-profit society · since 1980', 'Towards a better', 'Arab childhood since 1980', 'Advancing specialized knowledge in early childhood development and education in the Arab world.', ['Learn about the Society', '/about'], ['Latest publications', '/publications']],
            ['board-members.jpg', '15% 35%', 'About us', 'A non-profit society', 'serving Arab children', 'We support new research and produce analytical, diagnostic and technical tools for early childhood and education.', ['Our mission', '/about']],
            ['honoring-ceremony.jpg', 'left center', 'Society news', 'Honouring the pioneers', 'of Arab childhood', "The Society's participations, meetings and tributes to the pioneers of Arab childhood.", ['Latest news', '/news']],
        ];

        foreach ($slides as $i => $slide) {
            [$file, $position, $kicker, $title, $highlight, $subtitle, $button, $second] = array_pad($slide, 8, null);

            HeroSlide::create([
                'site' => Site::Ksaac,
                'kicker' => $this->t($kicker),
                'title' => $this->t($title),
                'highlight' => $this->t($highlight),
                'subtitle' => $this->t($subtitle),
                'button_label' => $this->t($button[0]),
                'button_url' => $button[1],
                'secondary_button_label' => isset($second) ? $this->t($second[0]) : null,
                'secondary_button_url' => $second[1] ?? null,
                'image_position' => $position,
                'sort' => $i + 1,
            ])->addMedia(database_path("seeders/assets/hero/$file"))->preservingOriginal()->toMediaCollection('image');
        }
    }

    private function socialLinks(): void
    {
        if (SocialLink::where('site', Site::Ksaac)->exists()) {
            return;
        }

        $links = [
            [SocialPlatform::X, 'https://twitter.com/KSAAC1'],
            [SocialPlatform::Facebook, 'https://www.facebook.com/pages/KSAAC/325315564313868'],
            [SocialPlatform::Pinterest, 'http://www.pinterest.com/ksaac202020/'],
            [SocialPlatform::LinkedIn, 'https://www.linkedin.com/pulse/activities/ksaac-ksaac+0_2mUZ4GyvTH9K002uR8XN1C'],
        ];

        foreach ($links as $i => [$platform, $url]) {
            SocialLink::create(['site' => Site::Ksaac, 'platform' => $platform, 'url' => $url, 'sort' => $i + 1]);
        }
    }

    /** Design photos for the homepage About and Journal blocks, only where none is set. */
    private function homepageImages(): void
    {
        $settings = app(HomepageSettings::class);
        $store = fn (string $file) => Storage::putFileAs('homepage', new File(database_path("seeders/assets/$file")), basename($file));

        if (! $settings->about_images) {
            $settings->about_images = [$store('hero/board-members.jpg')];
        }
        $settings->journal_image ??= $store('homepage/arab-childhood-journal.webp');
        $settings->save();
    }

    private function ordered(string $model, array $rows): void
    {
        if ($model::exists()) {
            return;
        }

        foreach ($rows as $i => $row) {
            $model::create($row + ['sort' => $i + 1]);
        }
    }

    private function menu(): void
    {
        if (MenuItem::where('site', Site::Ksaac)->exists()) {
            return;
        }

        // The approved design's navigation (labels from the JSON lang files).
        $t = fn (string $en) => $this->t($en);
        $tree = [
            [$t('Home'), '/'],
            [$t('About Us'), '/about', [
                [$t('About Us'), '/about', [], null, false, 'info'],
                [$t('Board of Directors'), '/board', [], null, false, 'users'],
                [$t('General Assembly'), '/assembly', [], null, false, 'assembly'],
            ]],
            [$t('Society Publications'), '/publications'],
            [$t('Society Projects'), '/projects'],
            [$t('Conferences'), '/events'],
            [$t('Information Center'), '/library'],
            [$t('Kids Corner'), '/kids', [], $t('Stories')],
            [$t('Journal of Arab Children'), 'https://www.jac-kw.org/'],
            [$t('Contact Us'), '/contact'],
        ];

        $this->createMenu($tree, null);
    }

    private function createMenu(array $items, ?int $parentId): void
    {
        foreach ($items as $i => $item) {
            [$label, $url, $children, $badge, $newTab, $icon] = array_pad($item, 6, null);

            $menuItem = MenuItem::create([
                'site' => Site::Ksaac,
                'parent_id' => $parentId,
                'label' => $label,
                'url' => $url,
                'badge' => $badge,
                'icon' => $icon,
                'open_in_new_tab' => (bool) $newTab,
                'sort' => $i + 1,
            ]);

            $this->createMenu($children ?? [], $menuItem->id);
        }
    }

    private function partners(): void
    {
        if (Partner::exists()) {
            return;
        }

        $partners = [
            ['moe.png', 'وزارة التربية — دولة الكويت', 'Ministry of Education — Kuwait'],
            ['ku.svg', 'جامعة الكويت', 'Kuwait University'],
            ['sba.svg', 'هيئة الشارقة للكتاب', 'Sharjah Book Authority'],
            ['ipa.png', 'الاتحاد الدولي للناشرين', 'International Publishers Association'],
            ['ibby.svg', 'المجلس الدولي لكتب اليافعين', 'International Board on Books for Young People (IBBY)'],
            ['shamaa.png', 'شبكة المعلومات العربية التربوية (شمعة)', 'Arab Educational Information Network (Shamaa)'],
            ['reggio.svg', 'ريجيو تشلدرن — ريجيو إميليا', 'Reggio Children — Reggio Emilia'],
            ['jac.png', 'مجلة الطفولة العربية', 'Journal of Arab Children'],
        ];

        foreach ($partners as $i => [$file, $ar, $en]) {
            Partner::create(['name' => ['ar' => $ar, 'en' => $en], 'sort' => $i + 1])
                ->addMedia(database_path("seeders/assets/partners/$file"))
                ->preservingOriginal()
                ->toMediaCollection('logo');
        }
    }
}
