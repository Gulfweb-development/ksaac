<?php

namespace App\Support\Import;

/**
 * Bot signups in the old ksaac.org and jac-kw.org forms (newsletter, book orders), recognised by the patterns seen in the 2026 dumps.
 * shortcut: tuned to that data only; rules are guesses, so a few real rows may drop and a few bots may pass.
 */
final class Spam
{
    /** Throwaway and form-tester domains that sent signups to the old site. */
    private const DOMAINS = [
        'automisly.org', 'checkform.email', 'chitthi.in', 'checkyourform.xyz', 'euploading.com', 'example.com', 'fextemp.com', 'fldubai.com',
        'forms-checker.online', 'garden31.ru', 'gmailwe.com', 'immenseignite.info', 'mailbox.in.ua', 'maxeza.click', 'maxxspace.com', 'merepost.com',
        'monochord.xyz', 'omggreatfoods.com', 'phtunneler.com', 'piasn.com', 'purline.top', 'pxodc.com', 'rottack.autos', 'rpdbk.com',
        'setxko.com', 'silesia.life', 'suttal.com', 'synaxarion.asia', 'testform.xyz', 'twitch.work', 'wheelry.boats', 'eewmaop.com',
    ];

    public static function email(?string $email): bool
    {
        $email = mb_strtolower(trim((string) $email));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return true;
        }

        [$local, $domain] = explode('@', $email);
        $label = explode('.', $domain)[0];

        return in_array($domain, self::DOMAINS, true)
            || str_starts_with($local, 'noreply')
            // Random 5-character domains with a digit: gy7n8.com, 2zmu7.com …
            || (preg_match('/^[a-z0-9]{5}$/', $label) && preg_match('/\d/', $label))
            // Gmail ignores dots, so bots scatter them: o.nipem.i.pe.s.5.55@gmail.com
            || ($domain === 'gmail.com' && substr_count($local, '.') >= 3)
            // Random 14-character mailbox: 1r4jd70k3xzqgi@…
            || (preg_match('/^[a-z0-9]{12,}$/', $local) && preg_match_all('/\d/', $local) >= 3 && preg_match_all('/[a-z]/', $local) >= 6 && ! preg_match('/^[a-z]+\d+$/', $local))
            // Made-up syllable names: bifewoyoxus008, hovozof112 (may also catch a real "samira12")
            || (bool) preg_match('/^[aeiou]?(?:[bcdfghjklmnpqrstvwxyz][aeiou]){3,}[a-z]?\d{1,3}$/', $local);
    }

    /** Random mixed-case letters: "mHDIavcFexJweNwXDmIXzz". */
    public static function name(?string $name): bool
    {
        $name = trim((string) $name);

        return $name === '' || (preg_match('/^[A-Za-z]{10,}$/', $name) && preg_match_all('/[A-Z]/', substr($name, 1)) >= 3);
    }
}
