<?php

use Illuminate\Support\Facades\DB;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * JAC site parts that were fixed in the templates, now edited in the ksaac admin:
 * website address, header button, search suggestions, top bar, footer columns, sidebars and home sections.
 * Defaults = what the site showed before, so nothing changes until an editor does.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $t = fn (string $ar, string $en) => ['ar' => $ar, 'en' => $en];
        $link = fn (string $ar, string $en, string $url, ?string $icon = null) => ['label' => $t($ar, $en), 'url' => $url, 'icon' => $icon];

        $this->migrator->add('jac.website_url');

        $this->migrator->add('jac.header_cta_label', $t('أرسل بحثك', 'Submit Research'));
        $this->migrator->add('jac.header_cta_url', '/submit');
        $this->migrator->add('jac.search_suggestions', [
            $t('اللغة', 'Language'), $t('الإبداع', 'Creativity'), $t('القيم', 'Values'), $t('التوحد', 'Autism'), $t('الرياضيات', 'Mathematics'),
        ]);

        $this->migrator->add('jac.parent_label', $t('الجمعية الكويتية لتقدم الطفولة العربية', 'Kuwait Society for the Advancement of Arab Children'));
        // Empty = the KSAAC_URL the JAC app is configured with.
        $this->migrator->add('jac.parent_url');
        $this->migrator->add('jac.util_links', []);

        $this->migrator->add('jac.footer_columns', [
            ['title' => $t('المجلة', 'The Journal'), 'links' => [
                $link('عن المجلة', 'About the Journal', '/about'),
                $link('هيئة التحرير', 'Editorial Board', '/board'),
                $link('قواعد النشر', 'Publishing Rules', '/rules'),
                // Hidden on the site while subscriptions are off.
                $link('نموذج الاشتراك', 'Subscription Form', '/subscribe'),
            ]],
            ['title' => $t('الأعداد والبحوث', 'Issues & Research'), 'links' => [
                $link('العدد الحالي', 'Current Issue', '/current-issue'),
                $link('أعداد المجلة', 'Journal Issues', '/issues'),
                $link('الأخبار والفعاليات', 'News & Events', '/news'),
                $link('إرسال بحث', 'Submit Research', '/submit'),
                $link('متابعة البحوث', 'Track Research', '/track'),
            ]],
        ]);

        // Sidebar boxes per page type, in display order.
        $this->migrator->add('jac.sidebars', [
            'page' => ['toc', 'contact'],
            'news' => ['related', 'researchers'],
            'issue' => ['related', 'researchers'],
            'submit' => ['correspondence', 'video', 'useful_links'],
        ]);
        $this->migrator->add('jac.researcher_links', [
            $link('إرسال بحث للنشر', 'Submit Research for Publication', '/submit', 'send'),
            $link('متابعة البحوث', 'Track Research', '/track', 'search'),
            $link('قواعد النشر', 'Publishing Rules', '/rules', 'doc'),
        ]);
        $this->migrator->add('jac.useful_links', [
            $link('قواعد النشر', 'Publishing Rules', '/rules', 'doc'),
            $link('متابعة البحوث', 'Track Research', '/track', 'search'),
        ]);

        // The board intro moves into its home section.
        $boardIntro = json_decode((string) DB::table('settings')->where('group', 'jac')->where('name', 'home_board_intro')->value('payload'), true) ?: $t('', '');
        $section = fn (string $key, array $fields = []) => ['key' => $key, 'visible' => true] + $fields + ['kicker' => $t('', ''), 'title' => $t('', ''), 'subtitle' => $t('', ''), 'url' => null];

        $this->migrator->add('jac.home_sections', [
            $section('slider'),
            $section('about'),
            $section('issues', ['kicker' => $t('أرشيف المجلة', 'Journal archive'), 'title' => $t('أعداد المجلة', 'Journal Issues'), 'subtitle' => $t('أكثر من مئة عدد منذ العدد الصفري في أبريل 1999، متاحة للتصفّح والتحميل.', 'More than a hundred issues since the zero issue in April 1999, available to browse and download.')]),
            $section('researchers'),
            $section('news', ['kicker' => $t('المركز الإعلامي', 'Media centre'), 'title' => $t('الأخبار والفعاليات', 'News & Events')]),
            $section('videos', ['kicker' => $t('مرئيات', 'Media'), 'title' => $t('فيديوهات', 'Videos'), 'url' => 'https://www.youtube.com/channel/UC3hRfKTSQ5q0HBTo-BSMgug']),
            $section('board', ['kicker' => $t('هيئة المجلة', 'Journal boards'), 'title' => $t('هيئة التحرير', 'Editorial Board'), 'subtitle' => $boardIntro]),
            $section('newsletter', ['title' => $t('الاشتراك في المراسلات', 'Mailing list'), 'subtitle' => $t('سجّل بريدك الإلكتروني ليصلك كل جديد عن إصدارات المجلة.', 'Register your email to receive news of every new issue.')]),
        ]);
        $this->migrator->delete('jac.home_board_intro');
    }
};
