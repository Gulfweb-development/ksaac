<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Brings homepage + KSAAC site settings in line with the approved design (section order, headings, About/Journal copy, contacts).
 * Copy comes from the JSON lang files (English key → ar.json / en.json) so it matches the static design text exactly.
 * Photos for the About/Journal blocks are added by KsaacContentSeeder.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $t = fn (?string $en) => $en ? ['ar' => __($en, [], 'ar'), 'en' => __($en, [], 'en')] : ['ar' => '', 'en' => ''];
        $section = fn (string $key, ?string $kicker = null, ?string $title = null, ?string $subtitle = null) => [
            'key' => $key, 'visible' => true, 'kicker' => $t($kicker), 'title' => $t($title), 'subtitle' => $t($subtitle),
        ];

        $this->migrator->update('homepage.sections', fn () => [
            $section('hero'),
            $section('stats'),
            $section('about', 'About us', 'A non-profit society serving Arab children'),
            $section('publications', 'Latest publications', 'Society Publications', 'Peer-reviewed books and studies on education and childhood.'),
            $section('news', 'Society news', 'Latest news', "The Society's participations, meetings and tributes to the pioneers of Arab childhood."),
            $section('journal', 'Periodical', 'Journal of Arab Children', 'Published with the support of the Kuwait Foundation for the Advancement of Sciences.'),
            $section('conferences', 'Conferences', 'Bringing researchers and educators together'),
            $section('project', 'Latest project'),
            $section('kids', 'Kids Corner', 'Illustrated stories for our children', 'Illustrated Arabic stories published by the Society — to read together as a family and keep local memory alive.'),
            $section('newsletter', null, 'Newsletter', "Join our mailing list to receive the Society's new publications and issues of the Journal of Arab Children."),
            $section('partners', 'Our partners', 'Partners and collaborators', 'Local, Arab and international organizations the Society works with on research, publishing and conferences.'),
        ]);

        $this->migrator->update('homepage.about_body', fn () => $t('The Kuwait Society for the Advancement of Arab Children has been a registered non-profit organization since 1980. It works to advance specialized knowledge in the development of young children and education in the Arab world, to support new pedagogical research, and to add analytical, diagnostic and technical tools.'));
        $this->migrator->update('homepage.about_quote', fn () => $t('Advancing specialized knowledge in early childhood development and education in the Arab world.'));
        $this->migrator->update('homepage.about_quote_by', fn () => $t('Our mission'));
        $this->migrator->update('homepage.about_button_label', fn () => $t('Learn about the Society'));
        $this->migrator->update('homepage.about_button_url', fn () => '/about');

        $this->migrator->update('homepage.journal_body', fn () => $t("A quarterly, peer-reviewed scientific journal offering readers interested in Arab childhood rigorous studies and research, along with general readings for specialists and the wider public. It also highlights the Society's scientific and educational activities and projects."));
        $this->migrator->update('homepage.journal_button_label', fn () => $t('Browse the journal'));
        $this->migrator->update('homepage.journal_url', fn () => 'https://www.jac-kw.org/');
        $this->migrator->update('homepage.journal_tags', fn () => array_map($t, ['Scientific research and studies', 'Arab childhood issues', 'Education and early development']));

        $address = fn (string $locale) => __('Sabah Al-Salem, Block 1, Street 117, Building 447, 2nd Floor, Office 16', [], $locale)."\n".__('P.O. Box 23928, Safat 13100 — Kuwait', [], $locale);
        $this->migrator->update('ksaac.phone', fn ($phone) => $phone ?: '+965 9796 0424');
        $this->migrator->update('ksaac.email', fn ($email) => $email ?: 'info@ksaac.org');
        $this->migrator->update('ksaac.address', fn ($value) => array_filter((array) $value) ? $value : ['ar' => $address('ar'), 'en' => $address('en')]);
        $this->migrator->update('ksaac.android_app_url', fn ($url) => $url ?: 'https://play.google.com/store/apps/details?id=appinventor.ai_wael_hasan_618.KSAAC');
        $this->migrator->update('ksaac.footer_about', fn () => $t('A non-profit society founded in 1980 to advance knowledge in early childhood development and education in the Arab world.'));
    }
};
