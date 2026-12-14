<?php

use App\Filament\Resources\PurchaseRequests\Pages\ViewPurchaseRequest;
use App\Filament\Resources\PurchaseRequests\PurchaseRequestResource;
use App\Models\Publication;
use App\Models\PurchaseRequest;
use App\Notifications\PurchaseRequested;
use App\Settings\KsaacSettings;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    // Livewire::test() skips the site locale middleware; the Arabic page (/purchase) runs in 'ar'.
    app()->setLocale('ar');
    Storage::fake('local');
    Notification::fake();

    $settings = app(KsaacSettings::class);
    $settings->email = 'orders@ksaac.test';
    $settings->save();

    $this->book = Publication::create(['title' => ['ar' => 'كتاب السلام', 'en' => 'Peace book'], 'slug' => 'peace', 'author' => ['ar' => 'الجمعية'], 'price' => 2.5, 'is_published' => true]);
});

function fillPurchaseForm($component, array $overrides = [])
{
    foreach ([
        'book' => test()->book->id,
        'quantity' => 2,
        'name' => 'Sara Ali',
        'phone' => '+965 9796 0424',
        'email' => 'sara@example.com',
        'address' => 'Salmiya, block 1, street 2, house 3',
        'message' => 'Please call before delivery.',
        ...$overrides,
    ] as $field => $value) {
        $component->set($field, $value);
    }

    return $component;
}

it('shows the purchase page with the bank details in both languages', function () {
    $this->get('/purchase')->assertOk()
        ->assertSee(['طلب شراء مطبوعات', 'نموذج طلب الشراء', 'كتاب السلام', 'بيانات التحويل البنكي', 'KW27 COMB 0000 0103 9692 2100 4140 12', 'الحساب بالدينار الكويتي']);

    $this->get('/en/purchase')->assertOk()
        ->assertSee(['Purchase publications', 'Peace book', 'Kuwaiti dinar account', 'SWIFT: COMBKWKW']);
});

it('preselects the book from the order button and shows its price', function () {
    Livewire::withQueryParams(['book' => $this->book->id])->test('site.purchase-form')
        ->assertSet('book', $this->book->id)
        ->assertSee('2.5 د.ك');

    // An unknown or unpublished book is not preselected.
    Livewire::withQueryParams(['book' => 999])->test('site.purchase-form')->assertSet('book', null);
});

it('saves the request with its receipt and emails the society', function () {
    fillPurchaseForm(Livewire::test('site.purchase-form'), ['receipt' => UploadedFile::fake()->image('deposit.jpg')])
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('sent', true);

    $request = PurchaseRequest::sole();
    expect($request)
        ->book_title->toBe('كتاب السلام')
        ->quantity->toBe(2)
        ->email->toBe('sara@example.com')
        ->handled_at->toBeNull()
        ->and($request->getFirstMedia('receipt'))->disk->toBe('local');

    Notification::assertSentTo(new AnonymousNotifiable, PurchaseRequested::class, fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'orders@ksaac.test');
});

it('rejects a request with missing or invalid fields', function () {
    $draft = Publication::create(['title' => ['ar' => 'مسودة'], 'slug' => 'draft', 'is_published' => false]);

    fillPurchaseForm(Livewire::test('site.purchase-form'), [
        'book' => $draft->id,
        'name' => '',
        'phone' => 'call me',
        'email' => 'not-an-email',
        'quantity' => 0,
        'receipt' => UploadedFile::fake()->create('virus.exe', 10),
    ])
        ->call('submit')
        ->assertHasErrors(['book', 'name', 'phone', 'email', 'quantity', 'receipt'])
        ->assertSet('sent', false);

    expect(PurchaseRequest::count())->toBe(0);
    Notification::assertNothingSent();
});

it('lists purchase requests in the admin and marks them handled', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(superAdmin(), 'admin');
    $request = PurchaseRequest::create(['publication_id' => $this->book->id, 'book_title' => 'كتاب السلام', 'name' => 'Sara', 'phone' => '1234567', 'email' => 'sara@example.com', 'address' => 'Kuwait']);
    $request->addMedia(UploadedFile::fake()->image('deposit.jpg'))->toMediaCollection('receipt');

    expect(PurchaseRequestResource::getNavigationBadge())->toBe('1')
        ->and(PurchaseRequestResource::canCreate())->toBeFalse();

    $this->get('/admin/purchase-requests')->assertOk()->assertSee('كتاب السلام');

    // The receipt shows as a link (a short-lived signed URL on the real private disk).
    $this->get('/admin/purchase-requests/'.$request->id)->assertOk()->assertSee('>deposit.jpg</a>', false);

    Livewire::test(ViewPurchaseRequest::class, ['record' => $request->getRouteKey()])
        ->assertOk()
        ->callAction('markHandled');

    expect($request->refresh()->handled_at)->not->toBeNull()
        ->and(PurchaseRequestResource::getNavigationBadge())->toBeNull();
});
