<?php

namespace App\Settings;

use App\Enums\Site;
use Spatie\LaravelSettings\Settings;

/** Site-wide SEO defaults. Every property is keyed by site value ('ksaac' / 'jac'). */
class SeoSettings extends Settings
{
    public array $title_template;

    // site => ['ar' => ..., 'en' => ...]
    public array $default_description;

    public array $default_image;

    public array $google_verification;

    public array $bing_verification;

    public array $robots;

    public static function group(): string
    {
        return 'seo';
    }

    public function for(string $key, Site $site): mixed
    {
        return $this->{$key}[$site->value] ?? null;
    }
}
