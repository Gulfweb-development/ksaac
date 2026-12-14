<?php

use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;
use App\Settings\HomepageSettings;
use App\Settings\JacSettings;
use App\Settings\KsaacSettings;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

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

/** One language from a bilingual settings value (['ar' => …, 'en' => …]); falls back to the other language when empty. */
function localized_value(?array $values, ?string $locale = null): string
{
    $locale ??= app()->getLocale();

    return (string) (($values[$locale] ?? null) ?: collect($values)->first(fn ($value) => filled($value), ''));
}

/**
 * Admin rich-editor HTML (translations array) in the current language, sanitised by Filament's renderer; '' when empty.
 * An emptied editor saves "<p></p>": that counts as empty, so the other language shows.
 */
function rich_text(?array $translations): string
{
    $html = localized_value(array_map(fn ($html) => filled(strip_tags((string) $html, '<img>')) ? $html : '', $translations ?? []));

    return $html === '' ? '' : RichContentRenderer::make($html)->fileAttachmentsDisk('public')->toHtml();
}

/** URL of a media conversion, or of the original file until that conversion exists. */
function media_url(?Media $media, string $conversion = 'web'): ?string
{
    if (! $media) {
        return null;
    }

    return $media->hasGeneratedConversion($conversion) ? $media->getUrl($conversion) : $media->getUrl();
}

/** An admin-entered link: "/about" becomes that page in the current language; full URLs, mailto: and tel: pass through. */
function site_link(?string $url): ?string
{
    if (blank($url)) {
        return null;
    }

    return str_starts_with($url, '/') ? localized_url($url) : $url;
}
