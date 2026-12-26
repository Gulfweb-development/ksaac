<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** Journal of Arab Children website: identity, contact, app links, footer and the bank accounts subscribers pay into. */
class JacSettings extends Settings
{
    public array $name;

    public ?string $logo;

    public ?string $favicon;

    public ?string $phone;

    public ?string $fax;

    public ?string $email;

    public array $address;

    public array $po_box;

    public ?string $ios_app_url;

    public ?string $android_app_url;

    public array $footer_about;

    public array $copyright;

    public array $bank_name;

    public array $account_holder;

    // Each account: currency, account_number, swift, iban.
    public array $bank_accounts;

    // Home page copy (bilingual). Aims: one per line. Image: public-disk path, empty = design cover.
    public array $home_about_kicker;

    public array $home_about_title;

    public array $home_about_body;

    public array $home_about_aims;

    public array $home_about_badge;

    public array $home_about_sponsor;

    public ?string $home_about_image;

    public array $home_researchers_kicker;

    public array $home_researchers_title;

    public array $home_researchers_body;

    public ?string $home_researchers_video_url;

    // Each section: key, visible, kicker, title, subtitle (bilingual), url. Order = display order. Keys: HOME_SECTIONS.
    public array $home_sections;

    // Public address of the JAC site (admin "View website" link); empty = config app.jac_url.
    public ?string $website_url;

    public array $header_cta_label;

    public ?string $header_cta_url;

    // Each: ['ar' => ..., 'en' => ...].
    public array $search_suggestions;

    // Top-bar link to the parent society; empty URL = the JAC app's KSAAC_URL.
    public array $parent_label;

    public ?string $parent_url;

    // Links: label (bilingual), url ("/about" or full URL), icon.
    public array $util_links;

    // Each column: title (bilingual), links.
    public array $footer_columns;

    // Page type (page, news, issue, submit) => box keys in display order. Keys: SIDEBAR_BOXES.
    public array $sidebars;

    public array $researcher_links;

    public array $useful_links;

    public const HOME_SECTIONS = ['slider', 'about', 'issues', 'researchers', 'news', 'videos', 'board', 'newsletter'];

    // Fields each home section shows on the site; the admin form shows only these.
    public const HOME_SECTION_FIELDS = [
        'slider' => [],
        'about' => [],
        'issues' => ['kicker', 'title', 'subtitle'],
        'researchers' => [],
        'news' => ['kicker', 'title'],
        'videos' => ['kicker', 'title', 'url'],
        'board' => ['kicker', 'title', 'subtitle'],
        'newsletter' => ['title', 'subtitle'],
    ];

    public const SIDEBAR_BOXES = [
        'page' => ['toc', 'contact', 'researchers', 'useful_links'],
        'news' => ['related', 'researchers', 'useful_links'],
        'issue' => ['related', 'researchers', 'useful_links'],
        'submit' => ['correspondence', 'video', 'useful_links', 'researchers'],
    ];

    public function websiteUrl(): string
    {
        return rtrim($this->website_url ?: config('app.jac_url'), '/');
    }

    public static function group(): string
    {
        return 'jac';
    }
}
