<?php

use App\Services\Import\KsaacImporter;
use App\Support\Import\Spam;

test('flags the bot emails seen in the old ksaac.org signups', function (string $email, bool $bot) {
    expect(Spam::email($email))->toBe($bot);
})->with([
    ['o.nipem.i.pe.s.5.55@gmail.com', true],
    ['1r4jd70k3xzqgi@fldubai.com', true],
    ['yqnzzxwh@checkform.email', true],
    ['uos8ggali@gy7n8.com', true],
    ['bifewoyoxus008@gmail.com', true],
    ['cagubohuc18@gmail.com', true],
    ['hovozof112@gmail.com', true],
    ['noreply@garden31.ru', true],
    ['not-an-email', true],
    ['nabilfathy1@gmail.com', false],
    ['faridaalnamakey992015@gmail.com', false],
    ['dr.hudash.h@gmail.com', false],
    ['el_monem.horus@hotmail.com', false],
    ['sabta274261@moe.ae', false],
    ['dana58@gmail.com', false],
    ['someone@yahoo.com', false],
]);

test('flags random mixed-case names', function (string $name, bool $bot) {
    expect(Spam::name($name))->toBe($bot);
})->with([
    ['mHDIavcFexJweNwXDmIXzz', true],
    ['', true],
    ['هيثم صيام محمد', false],
    ['John Smith', false],
    ['Mohammed', false],
]);

test('reads the old free-text prices in KD', function (string $text, ?float $price) {
    expect(KsaacImporter::price($text))->toBe($price);
})->with([
    [' 2 د.ك كويتيا أو ما يعادله', 2.0],
    ['4د.ك', 4.0],
    ['250 فلس كويتيا أو ما يعادله', 0.25],
    ['', null],
]);
