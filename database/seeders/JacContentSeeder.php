<?php

namespace Database\Seeders;

use App\Enums\Site;
use App\Enums\SocialPlatform;
use App\Models\HeroSlide;
use App\Models\Issue;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\SocialLink;
use App\Models\Video;
use Illuminate\Database\Seeder;

/**
 * Starter content for jac-kw.org (header menu, home page), taken from the approved JAC design.
 * Each step only fills what is still empty, so it is safe to re-run and never overrides editors.
 * php artisan db:seed --class=JacContentSeeder
 */
class JacContentSeeder extends Seeder
{
    public function run(): void
    {
        // Imported slides arrive switched off; the design uses exactly these five pictures.
        if (! HeroSlide::where('site', Site::Jac)->where('is_active', true)->exists()) {
            HeroSlide::where('site', Site::Jac)->update(['is_active' => true]);
        }

        $this->menu();
        $this->pages();

        if (! SocialLink::where('site', Site::Jac)->exists()) {
            $links = [
                [SocialPlatform::X, 'https://twitter.com/jornalofarchild'],
                [SocialPlatform::Instagram, 'https://www.instagram.com/journalofarabchildren'],
                [SocialPlatform::YouTube, 'https://www.youtube.com/channel/UC3hRfKTSQ5q0HBTo-BSMgug'],
            ];
            foreach ($links as $i => [$platform, $url]) {
                SocialLink::create(['site' => Site::Jac, 'platform' => $platform, 'url' => $url, 'sort' => $i + 1]);
            }
        }

        if (! Video::exists()) {
            $videos = [
                ['VfgMryYXeo8', 'كيفية إرسال بحث للنشر بمجلة الطفولة العربية', 'How to submit research to the Journal of Arab Children'],
                ['tnn9f8lKMMM', 'مجلة الطفولة العربية — The Journal of Arab Children', 'The Journal of Arab Children'],
                ['QxGF29Y0p00', 'سمو الأمير يستقبل رئيس وأعضاء الجمعية الكويتية لتقدم الطفولة العربية', 'His Highness the Amir receives the Chair and members of the Kuwait Society for the Advancement of Arab Children'],
                ['UpK7A47fj4M', 'الجمعية الكويتية لتقدم الطفولة العربية', 'Kuwait Society for the Advancement of Arab Children'],
            ];
            foreach ($videos as $i => [$id, $ar, $en]) {
                Video::create(['title' => ['ar' => $ar, 'en' => $en], 'youtube_url' => "https://www.youtube.com/watch?v=$id", 'is_active' => true, 'sort' => $i + 1]);
            }
        }

        // Issue themes (ملف العدد) shown in the design; only issues whose theme is still empty.
        $themes = [
            108 => ['البحث التربوي في خدمة الطفولة', 'Educational Research in the Service of Childhood'],
            107 => ['الطفولة والقيم الاجتماعية', 'Childhood and Social Values'],
            106 => ['الطفولة والجانب النفسي والسلوكي', 'Childhood: Psychological and Behavioural Aspects'],
            105 => ['بحوث ودراسات محكّمة', 'Peer-reviewed research and studies'],
            95 => ['الطفولة والإبداع', 'Childhood and Creativity'],
            94 => ['الطفولة والتواصل اللغوي', 'Childhood and Language Communication'],
            92 => ['الواجبات المنزلية: تصورات واتجاهات', 'Homework: Perceptions and Attitudes'],
            91 => ['الأجهزة الذكية - الألعاب الإلكترونية', 'Smart Devices and Electronic Games'],
        ];
        foreach (Issue::whereIn('number', array_keys($themes))->get() as $issue) {
            if (blank($issue->getTranslation('theme', 'ar', false))) {
                [$ar, $en] = $themes[$issue->number];
                $issue->update(['theme' => ['ar' => $ar, 'en' => $en]]);
            }
        }
    }

    /**
     * The imported About, Publishing rules and Call for papers pages are old-site layout tables (everything bold, broken image links).
     * Replace them with the design's cleaned-up text (same content, AR + EN) while they are still that imported markup.
     */
    private function pages(): void
    {
        $pages = [
            'about' => ['about', null],
            'publishing-rules' => ['rules', ['ar' => 'الشروط والمعايير المعتمدة لقبول البحوث والدراسات والتقارير للنشر في المجلة.', 'en' => 'The conditions and standards for accepting research, studies and reports for publication in the journal.']],
            // The submit page lists this page's numbered themes as the form's theme choices.
            'call-for-papers' => ['submit', ['ar' => 'دعوة إلى الباحثين العرب للمشاركة في مجلة الطفولة العربية بثوبها الجديد.', 'en' => 'An invitation to Arab researchers to contribute to the renewed Journal of Arab Children.']],
        ];

        foreach ($pages as $slug => [$file, $lead]) {
            $page = Page::where('site', Site::Jac)->where('slug', $slug)->first();
            if (! $page || ! str_contains((string) $page->getTranslation('content', 'ar', false), '<table')) {
                continue;
            }

            $content = fn (string $locale) => file_get_contents(__DIR__."/assets/jac/$file.$locale.html");
            $page->update(array_filter([
                'content' => ['ar' => $content('ar'), 'en' => $content('en')],
                'meta_description' => blank($page->getTranslations('meta_description')) ? $lead : null,
            ]));
        }
    }

    /** The design's header menu: top items, dropdown headings (no link) and their links. The site renders two levels. */
    private function menu(): void
    {
        if (MenuItem::where('site', Site::Jac)->exists()) {
            return;
        }

        $menu = [
            ['الرئيسية', 'Home', '/'],
            ['عن المجلة', 'About', null, [
                ['عن المجلة', 'About the Journal', '/about', 'info'],
                ['هيئة التحرير', 'Editorial Board', '/board', 'users'],
                ['قواعد النشر', 'Publishing Rules', '/rules', 'doc'],
            ]],
            ['الأعداد', 'Issues', null, [
                ['العدد الحالي', 'Current Issue', '/current-issue', 'book'],
                ['أعداد المجلة', 'Journal Issues', '/issues', 'books'],
            ]],
            ['للباحثين', 'Researchers', null, [
                ['إرسال بحث للنشر', 'Submit Research for Publication', '/submit', 'send'],
                ['متابعة البحوث', 'Track Research', '/track', 'search'],
                ['قواعد النشر', 'Publishing Rules', '/rules', 'doc'],
            ]],
            ['الأخبار والفعاليات', 'News & Events', '/news'],
            ['الاشتراك', 'Subscription', '/subscribe'],
            ['اتصل بنا', 'Contact Us', '/contact'],
        ];

        foreach ($menu as $i => $top) {
            $parent = MenuItem::create(['site' => Site::Jac, 'label' => ['ar' => $top[0], 'en' => $top[1]], 'url' => $top[2], 'sort' => $i + 1]);
            foreach ($top[3] ?? [] as $j => [$ar, $en, $url, $icon]) {
                MenuItem::create(['site' => Site::Jac, 'parent_id' => $parent->id, 'label' => ['ar' => $ar, 'en' => $en], 'url' => $url, 'icon' => $icon, 'sort' => $j + 1]);
            }
        }
    }
}
