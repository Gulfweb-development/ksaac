<?php

use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('serves the public home in Arabic at / and English at /en', function () {
    $this->withoutVite();

    $this->get('/')->assertOk()
        ->assertSee('<html lang="ar" dir="rtl">', false)
        ->assertSee('href="'.url('/en').'" hreflang="en"', false);

    $this->get('/en')->assertOk()
        ->assertSee('<html lang="en" dir="ltr">', false)
        ->assertSee('href="'.url('/').'" hreflang="ar"', false);
});

it('ignores the session locale on the public site', function () {
    $this->withoutVite();

    $this->withSession(['locale' => 'en'])->get('/')->assertSee('dir="rtl"', false);
});

it('builds localized and alternate urls', function () {
    expect(localized_url('news', 'ar'))->toBe(url('news'))
        ->and(localized_url('news', 'en'))->toBe(url('en/news'))
        ->and(localized_url('/', 'en'))->toBe(url('en'));

    $this->get('/en');
    expect(alternate_locale_url())->toBe(url('/'));
});

it('returns 404 for unknown addresses', function () {
    $this->get('/xx')->assertNotFound();
});

it('requires authentication for the api user endpoint', function () {
    $this->getJson('/api/user')->assertUnauthorized();
});

it('returns the authenticated user from the api', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->getJson('/api/user')
        ->assertOk()
        ->assertJsonPath('email', $user->email);
});

it('hides the api docs from guests', function () {
    $this->get('/docs/api')->assertForbidden();
});

it('shows the api docs to admins', function () {
    $this->actingAs(Admin::factory()->create(), 'admin')
        ->get('/docs/api')
        ->assertOk();
});
