<?php

use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;
use App\Settings\HomepageSettings;
use App\Settings\JacSettings;
use App\Settings\KsaacSettings;

/** setting('group.key') or a nested path such as setting('ksaac.org_name.ar'). */
function setting($key, $default = null)
{
    $groups = [
        'general' => GeneralSettings::class,
        'contact' => ContactSettings::class,
        'ksaac' => KsaacSettings::class,
        'homepage' => HomepageSettings::class,
        'jac' => JacSettings::class,
    ];

    try {
        [$group, $path] = array_pad(explode('.', $key, 2), 2, null);

        if (! isset($groups[$group]) || $path === null) {
            return $default;
        }

        return data_get(app($groups[$group])->toArray(), $path) ?? $default;
    } catch (Throwable $th) {
        return $default;
    }
}

/** Public site URL in a language: localized_url('news') → /news (ar) or /en/news (en). */
function localized_url(string $path = '/', ?string $locale = null): string
{
    $locale ??= app()->getLocale();
    $path = trim($path, '/');

    return url($locale === 'en' ? 'en/'.$path : $path);
}

/** The current public page in the other language (for the language switch and hreflang). */
function alternate_locale_url(?string $locale = null): string
{
    $locale ??= app()->getLocale() === 'en' ? 'ar' : 'en';
    $path = preg_replace('#^en(/|$)#', '', trim(request()->path(), '/'));

    return localized_url($path, $locale);
}
