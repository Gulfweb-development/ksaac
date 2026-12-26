<?php

namespace App\Support;

use App\Settings\JacSettings;
use App\Settings\KsaacSettings;
use Illuminate\Support\Facades\Storage;

/**
 * Letterhead for emails (resources/views/vendor/mail): logo, names, colour, contact line.
 * 'jac' for anything the journal sends (reviews, submissions, researcher accounts, subscriptions); 'ksaac' otherwise.
 * A notification picks it with ->markdown('notifications::email', ['brand' => MailBrand::JAC]). Same shape as the JAC app's MailBrand.
 */
class MailBrand
{
    public const JAC = 'jac';

    public static function get(?string $key = null): array
    {
        if ($key === self::JAC) {
            $jac = app(JacSettings::class);

            return [
                'name' => localized_value($jac->name) ?: __('Journal of Arab Children'),
                'tagline' => __('Kuwait Society for the Advancement of Arab Children'),
                'logo' => $jac->logo ? Storage::disk('public')->url($jac->logo) : asset('images/jac-emblem.png'),
                'url' => $jac->websiteUrl().(app()->getLocale() === 'en' ? '/en' : ''),
                'color' => '#2F6390',
                'contact' => array_values(array_filter([localized_value($jac->po_box), $jac->phone, $jac->email])),
                'copyright' => localized_value($jac->copyright),
            ];
        }

        $ksaac = app(KsaacSettings::class);

        return [
            'name' => localized_value($ksaac->org_name) ?: config('app.name'),
            'tagline' => localized_value($ksaac->tagline),
            'logo' => $ksaac->logo ? Storage::disk('public')->url($ksaac->logo) : asset('images/ksaac-logo.png'),
            'url' => localized_url('/'),
            'color' => '#1B5FAA',
            'contact' => array_values(array_filter([localized_value($ksaac->address), $ksaac->phone, $ksaac->email])),
            'copyright' => localized_value($ksaac->copyright),
        ];
    }
}
