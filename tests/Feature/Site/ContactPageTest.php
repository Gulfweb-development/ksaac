<?php

use App\Enums\Site;
use App\Enums\SocialPlatform;
use App\Models\ContactMessage;
use App\Models\SocialLink;
use App\Notifications\ContactMessageReceived;
use App\Settings\KsaacSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    // Livewire::test() skips the site locale middleware; the Arabic page (/contact) runs in 'ar'.
    app()->setLocale('ar');
    Notification::fake();

    $settings = app(KsaacSettings::class);
    $settings->email = 'info@ksaac.test';
    $settings->phone = '+965 9796 0424';
    $settings->address = ['ar' => "صباح السالم\nص.ب 23928", 'en' => 'Sabah Al Salem'];
    $settings->save();
});

it('shows contact details, social links and the form in both languages', function () {
    SocialLink::create(['site' => Site::Ksaac, 'platform' => SocialPlatform::Facebook, 'url' => 'https://facebook.com/ksaac', 'is_active' => true]);

    $this->get('/contact')->assertOk()
        ->assertSee(['اتصل بنا', 'صباح السالم<br />', 'ص.ب 23928', 'href="tel:+96597960424"', 'mailto:info@ksaac.test', 'فيسبوك', 'https://facebook.com/ksaac', 'أرسل لنا رسالة', 'استفسار عام'], false);

    $this->get('/en/contact')->assertOk()
        ->assertSee(['Contact Us', 'Sabah Al Salem', 'Facebook', 'Send us a message', 'General enquiry']);
});

it('saves the message in Arabic subject and emails the society', function () {
    Livewire::test('site.contact-form')
        ->set('name', 'Sara Ali')
        ->set('email', 'sara@example.com')
        ->set('phone', '+965 1234 5678')
        ->set('subject', 'Arab Childhood Journal')
        ->set('message', 'Hello')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('sent', true)
        ->assertSee('شكراً لتواصلك معنا');

    expect(ContactMessage::sole())
        ->site->toBe(Site::Ksaac)
        ->subject->toBe('مجلة الطفولة العربية')
        ->email->toBe('sara@example.com')
        ->read_at->toBeNull();

    Notification::assertSentTo(new AnonymousNotifiable, ContactMessageReceived::class,
        fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'info@ksaac.test');
});

it('validates the form and limits repeated messages', function () {
    Livewire::test('site.contact-form')
        ->set('email', 'not-an-email')
        ->set('phone', 'abc')
        ->set('subject', 'Something else')
        ->call('submit')
        ->assertHasErrors(['name', 'email', 'phone', 'subject', 'message'])
        ->assertSee('يرجى إدخال بريد إلكتروني صحيح');

    expect(ContactMessage::count())->toBe(0);

    foreach (range(1, 6) as $i) {
        $component = Livewire::test('site.contact-form')->set('name', "N$i")->set('email', "a$i@example.com")->set('message', 'Hi')->call('submit');
    }
    $component->assertHasErrors('name');
    expect(ContactMessage::count())->toBe(5);
});
