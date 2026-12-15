<?php

namespace Database\Seeders;

use App\Enums\Site;
use App\Enums\SocialPlatform;
use App\Models\BoardMember;
use App\Models\HeroSlide;
use App\Models\MenuItem;
use App\Models\Page;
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
        $this->boardMembers();
        $this->aboutPage();
    }

    /**
     * Admin page "about": the design's intro text, subtitle and photo, each only where still empty or the old one-line placeholder.
     * Unpublishes the imported old-site pages (about-1 board, about-3 intro, about-4 assembly) now covered by /about, /board, /assembly.
     */
    private function aboutPage(): void
    {
        $page = Page::firstOrNew(['site' => Site::Ksaac, 'slug' => 'about']);
        $placeholder = ['', '<p>تأسست الجمعية عام 1980 كجمعية نفع عام.</p>'];

        if (! $page->exists) {
            $page->fill(['title' => ['ar' => 'عن الجمعية', 'en' => 'About the Society'], 'is_published' => true]);
        }
        if (in_array(trim((string) $page->getTranslation('content', 'ar', false)), $placeholder, true)) {
            $page->content = [
                'ar' => '<p>أنشئت الجمعية الكويتية لتقدم الطفولة العربية عام 1980م كجمعية من جمعيات النفع العام، تهدف إلى تقدم المعارف الخاصة بتطوير الطفولة المبكرة والتربية في العالم العربي، والمساعدة على تطوير أبحاث علمية جديدة مناسبة عن هذه المرحلة، إضافة إلى المواد التحليلية والتشخيصية والتقنية، في محاولة منها لإضاءة الجوانب التي لم تتناولها المؤسسات الحكومية أو التعليمية في التربية المعاصرة.</p><p>أسّس الجمعية عشرون مؤسساً في ديسمبر 1980.</p>',
                'en' => '<p>The Kuwait Society for the Advancement of Arab Children was established in 1980 as a public-benefit society. It aims to advance knowledge on early childhood development and education in the Arab world and to help develop new scientific research on this stage, along with analytical, diagnostic and technical materials, in an effort to shed light on aspects that government and educational institutions have not addressed in contemporary education.</p><p>The Society was founded by twenty founding members in December 1980.</p>',
            ];
        }
        if (! $page->getTranslation('meta_description', 'ar', false)) {
            $page->meta_description = [
                'ar' => 'جمعية نفع عام تعمل منذ عام 1980 على تقدم المعارف الخاصة بتطوير الطفولة المبكرة والتربية في العالم العربي.',
                'en' => 'A public-benefit society working since 1980 to advance knowledge on early childhood development and education in the Arab world.',
            ];
        }
        $page->save();

        if (! $page->getFirstMedia('featured')) {
            $page->addMedia(database_path('seeders/assets/hero/board-members.jpg'))->preservingOriginal()->toMediaCollection('featured');
        }

        Page::where('site', Site::Ksaac)->whereIn('slug', ['about-1', 'about-3', 'about-4'])->update(['is_published' => false]);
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

    /** Board of directors from the approved design (Arabic only), with photos. Skips when any member exists. */
    private function boardMembers(): void
    {
        if (BoardMember::exists()) {
            return;
        }

        // [photo, name, position, summary, bio (one point per line)?]
        $members = [
            ['board-hassan-al-ebraheem.jpg', 'د. حسن علي الإبراهيم', 'رئيس مجلس الإدارة', 'وزير التربية سابقاً وأكاديمي، ومدير جامعة الكويت (1976–1980).', implode(chr(10), [
                'وزير التربية سابقاً وأكاديمي. بكالوريوس أنظمة حكومات من الولايات المتحدة 1996م، ودكتوراه في العلاقات الدولية من جامعة إنديانا بالولايات المتحدة.',
                'عمل أستاذاً في قسم العلوم السياسية في جامعة الكويت، ثم عميداً لكلية التجارة (1972–1980)، ثم مديراً للجامعة (1976–1980).',
                'وزير التربية في 1985م.',
                'عضو مؤسس للمنظمة العربية لحقوق الإنسان، وكان عضواً في مجلس أمناء كلية نامورا للدراسات الإدارية في طوكيو، وعضو مجلس إدارة مؤسسة الكويت للتقدم العلمي، وعضواً في مجلس أمناء المجلس الاستشاري الدولي للجامعة الأميركية في بيروت.',
                'رئيس مجلس إدارة الجمعية الكويتية لتقدم الطفولة العربية.',
                'عضو مركز دراسات الوحدة العربية، وله إسهامات حديثة في مجال التربية العربية.',
                'ممثل دولة الكويت في المجلس التنفيذي لليونسكو.',
                'له عدة مؤلفات منها: قضايا معاصرة في السياسة الدولية، الدول الصغيرة والنظام الدولي، وجهاً لوجه.',
            ])],
            ['board-ali-al-jaafer.jpg', 'أ.د. علي عاشور الجعفر', 'نائب الرئيس', 'أستاذ بقسم المناهج وطرق التدريس في كلية التربية بجامعة الكويت.', implode(chr(10), [
                'بكالوريوس في طرق تدريس اللغة العربية – كلية التربية، جامعة الكويت.',
                'ماجستير التربية في المرحلة الابتدائية – جامعة إنديانا بلومنجتون، الولايات المتحدة الأمريكية.',
                'أستاذ بقسم المناهج وطرق التدريس في كلية التربية، جامعة الكويت.',
                'حاصل على جائزة أفضل أطروحة دكتوراه على مستوى قسم المناهج في كلية التربية بجامعة إنديانا بلومنجتون بالولايات المتحدة.',
                'مدير مركز التربية العملية بكلية التربية (2004–2006).',
                'مدير برنامج الماجستير بقسم المناهج (2010–2011).',
                'عضو لجنة تطوير مناهج وزارة التربية، وعضو لجنة إعداد منهج الديمقراطية وحقوق الإنسان.',
                'عضو لجنة تحكيم العروض المسرحية في المجلس الوطني للثقافة والفنون والآداب.',
                'عضو American Educational Research Association، وChildren’s Literature Association، وNational Association for the Education of Young Children.',
                'من إصداراته: خالد سعود الزيد سيرة ومنهج، ساداكو وطيور الكركي الورقية الألف، قصة مربع، رائحة الألوان، خالد سعود الزيد الأعمال الشعرية الكاملة، في الساعة جدول ضرب، حمد الرجيب المنارة وتحولات الأمكنة، والكائن المندهش الجميل: قراءة في الخيال الشعري عند الأطفال.',
            ])],
            ['board-bader-malallah.jpg', 'د. بدر عثمان مال الله', 'أمين السر', 'المدير العام للمعهد العربي للتخطيط بالكويت (2011–2023).', implode(chr(10), [
                'تولى منصب المدير العام لـ«المعهد العربي للتخطيط» بالكويت بناءً على ترشيح مجلس الوزراء (أكتوبر 2011 – سبتمبر 2023).',
                'شغل منذ العام 2000 منصب مستشار التنمية البشرية والسياسة العامة في الصندوق العربي للإنماء الاقتصادي والاجتماعي.',
                'عضو في اللجنة الاستشارية الاقتصادية برئاسة أمير دولة الكويت الشيخ صباح الأحمد الجابر الصباح.',
                'عضو في المجلس الأعلى للتخطيط والتنمية في الكويت منذ العام 2009.',
                'عضو والمستشار الخاص لرئيس مجلس الأمة الكويتي منذ العام 1996.',
                'عضو هيئة تحرير التقرير الاقتصادي العربي الموحّد، وعضو هيئة تحرير مجلة «عالم الفكر».',
                'عضو مجلس أمناء الشبكة العربية للمنظمات الأهلية، وعضو مجلس أمناء المركز الإقليمي لتطوير البرمجيات التعليمية.',
                'عضو في المجلس الاستشاري لتقرير التنمية الإنسانية لبرنامج الأمم المتحدة الإنمائي (2004–2009).',
                'شارك في عدد من المؤتمرات الإقليمية والدولية ذات الصلة بمجالات التنمية الاقتصادية والاجتماعية، وله أوراق ودراسات في التنمية البشرية والسياسة العامة والعمالة والإقراض الصغير وتطوير التعليم.',
                'دكتوراه سياسات عامة – حكومة من جامعة كليرمونت الأميركية، وماجستير المنظمات الاقتصادية الدولية – الأمم المتحدة من جامعة أوهايو، وبكالوريوس اقتصاد وعلوم سياسية من جامعة الكويت (1979).',
            ])],
            ['board-dirar-al-ghanem.jpg', 'السيد ضرار يوسف الغانم', 'أمين الصندوق', 'مؤسس شركة الغانم الدولية لإدارة المشاريع والاستثمارات الخاصة.'],
            ['board-abdullatif-al-hamad.jpg', 'السيد عبداللطيف يوسف الحمد', 'عضو المجلس', 'رئيس مجلس إدارة والمدير العام للصندوق العربي للإنماء الاقتصادي والاجتماعي.'],
            ['board-faisal-al-mutawa.jpg', 'السيد فيصل علي عبدالوهاب المطوع', 'عضو المجلس', 'نائب الرئيس والعضو المنتدب لشركة علي عبدالوهاب وأولاده وشركاهم.'],
            ['board-qutaiba-al-ghanem.jpg', 'السيد قتيبة يوسف الغانم', 'عضو المجلس', 'رجل أعمال.'],
        ];

        foreach ($members as $i => [$photo, $name, $position, $summary]) {
            BoardMember::create([
                'name' => ['ar' => $name],
                'position' => ['ar' => $position],
                'summary' => ['ar' => $summary],
                'bio' => isset($members[$i][4]) ? ['ar' => $members[$i][4]] : null,
                'sort' => $i + 1,
            ])->addMedia(database_path("seeders/assets/board/$photo"))->preservingOriginal()->toMediaCollection('photo');
        }
    }
}
