<?php

use App\Models\Publication;
use App\Models\PurchaseRequest;
use App\Notifications\PurchaseRequested;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Purchase page: order form + order summary + bank transfer details.
 * Saves a PurchaseRequest (receipt → private media) and emails the society (KSAAC website settings email).
 */
new class extends Component
{
    use WithFileUploads;

    public ?int $book = null;

    public int $quantity = 1;

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $address = '';

    public string $message = '';

    public $receipt = null;

    public bool $sent = false;

    // Page language at render time; Livewire update requests skip the site locale middleware.
    #[Locked]
    public string $locale = 'ar';

    public function mount(): void
    {
        $this->locale = app()->getLocale();
        // ?book=ID from a publication's "Order" button.
        $this->book = $this->publications->firstWhere('id', request()->integer('book'))?->id;
    }

    #[Computed]
    public function publications()
    {
        return Publication::query()->published()->orderByRaw('year is null')->orderByDesc('year')->orderByDesc('id')->get(['id', 'title', 'author', 'price']);
    }

    #[Computed]
    public function selected(): ?Publication
    {
        return $this->book ? Publication::query()->published()->with('media')->find($this->book) : null;
    }

    public function submit(): void
    {
        app()->setLocale($this->locale);

        $this->validate([
            'book' => ['required', 'integer', fn ($attribute, $value, $fail) => $this->publications->contains('id', $value) || $fail(__('Please choose a book.'))],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:40', 'regex:/^[0-9+()\-\s]{6,}$/'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'address' => ['required', 'string', 'max:300'],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'message' => ['nullable', 'string', 'max:2000'],
        ], [
            'book.required' => __('Please choose a book.'),
            'quantity.*' => __('Enter a quantity from 1 to 99.'),
            'phone.regex' => __('Please enter a valid phone number.'),
            'email.*' => __('Please enter a valid email address.'),
            'receipt.*' => __('The receipt must be an image or PDF up to 5 MB.'),
            '*.required' => __('This field is required.'),
            '*.max' => __('This text is too long.'),
        ]);

        $key = 'purchase:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('name', __('Too many attempts. Please try again in a few minutes.'));

            return;
        }
        RateLimiter::hit($key, 600);

        $request = PurchaseRequest::create([
            'publication_id' => $this->book,
            'book_title' => $this->selected->title,
            'quantity' => $this->quantity,
            'name' => trim($this->name),
            'phone' => trim($this->phone),
            'email' => trim($this->email),
            'address' => trim($this->address),
            'message' => trim($this->message) ?: null,
            'locale' => $this->locale,
        ]);

        if ($this->receipt) {
            $request->addMedia($this->receipt->getRealPath())
                ->usingFileName('receipt-'.$request->id.'.'.$this->receipt->getClientOriginalExtension())
                ->toMediaCollection('receipt');
        }

        // The request is saved either way; a mail failure must not lose it or show the buyer an error.
        if ($to = setting('ksaac.email')) {
            try {
                Notification::route('mail', $to)->notify((new PurchaseRequested($request))->locale('ar'));
            } catch (Throwable $e) {
                report($e);
            }
        }

        $this->reset('book', 'quantity', 'name', 'phone', 'email', 'address', 'message', 'receipt');
        $this->sent = true;
    }
};
?>

@php
    $bankAccounts = setting('ksaac.bank_accounts', []);
    $selected = $this->selected;
@endphp
<div class="purchase-grid">
    <div class="card form-card rv">
        <h2>{{ __('Purchase request form') }}</h2>
        @if ($sent)
            <p class="form-ok" role="status">{{ __('Thank you, we have received your request. We will contact you to confirm the order and delivery date.') }}</p>
        @else
            <p class="form-note" style="margin-top:6px">{!! __('Fields marked with :mark are required.', ['mark' => '<span style="color:#B4232F">*</span>']) !!}</p>
            <form class="pform" wire:submit="submit" novalidate>
                <div class="form-grid">
                    <x-site.form-field name="book" :label="__('Book')" required full>
                        <select id="f-book" wire:model.live="book" required>
                            <option value="">{{ __('Choose the book…') }}</option>
                            @foreach ($this->publications as $publication)
                                <option value="{{ $publication->id }}">{{ $publication->title }}</option>
                            @endforeach
                        </select>
                    </x-site.form-field>
                    <x-site.form-field name="quantity" :label="__('Quantity')">
                        <input id="f-quantity" wire:model="quantity" type="number" min="1" max="99" inputmode="numeric">
                    </x-site.form-field>
                    <x-site.form-field name="name" :label="__('Your name')" required>
                        <input id="f-name" wire:model="name" type="text" autocomplete="name" required>
                    </x-site.form-field>
                    <x-site.form-field name="phone" :label="__('Phone number')" required>
                        <input id="f-phone" wire:model="phone" type="tel" autocomplete="tel" dir="ltr" required>
                    </x-site.form-field>
                    <x-site.form-field name="email" :label="__('Email address')" required>
                        <input id="f-email" wire:model="email" type="email" autocomplete="email" dir="ltr" required spellcheck="false">
                    </x-site.form-field>
                    <x-site.form-field name="address" :label="__('Delivery address')" required full>
                        <input id="f-address" wire:model="address" type="text" autocomplete="street-address" required placeholder="{{ __('Area, block, street, house') }}">
                    </x-site.form-field>
                    <x-site.form-field name="receipt" :label="__('Deposit receipt')" full>
                        <label class="upload" for="f-receipt">
                            <span class="up-ic" aria-hidden="true"><x-site.icon name="upload" size="22" /></span>
                            <span class="up-text">
                                <b wire:loading.remove wire:target="receipt">{{ $receipt ? $receipt->getClientOriginalName() : __('Choose an image or PDF file') }}</b>
                                <b wire:loading wire:target="receipt">{{ __('Uploading…') }}</b>
                                <small>{{ __('Bank transfer receipt (JPG, PNG or PDF)') }}</small>
                            </span>
                            <input id="f-receipt" wire:model="receipt" type="file" accept="image/*,.pdf" class="sr">
                        </label>
                    </x-site.form-field>
                    <x-site.form-field name="message" :label="__('Message')" full>
                        <textarea id="f-message" wire:model="message" placeholder="{{ __('Any notes about the order or delivery') }}"></textarea>
                    </x-site.form-field>
                </div>
                <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap;margin-top:20px">
                    <button type="submit" class="btn btn-primary" style="border:0;cursor:pointer;font-family:inherit" wire:loading.attr="disabled">{{ __('Send request') }} <x-site.icon name="arrow" /></button>
                </div>
            </form>
        @endif
    </div>

    <aside class="purchase-side">
        <div class="card side-card order-card rv">
            <h3>{{ __('Order summary') }}</h3>
            <div class="order-book">
                <span class="ob-cover">
                    @if ($selected && ($cover = media_url($selected->getFirstMedia('cover'))))
                        <img src="{{ $cover }}" alt="">
                    @endif
                </span>
                <span class="ob-info">
                    @if ($selected)
                        <b>{{ $selected->title }}</b>
                        @if ($selected->author)
                            <small>{{ $selected->author }}</small>
                        @endif
                        <small class="ob-price">{{ $selected->priceLabel() ? __('Price: :price', ['price' => $selected->priceLabel()]) : __('The price is confirmed with the order.') }}</small>
                    @else
                        <b>{{ __('No book chosen yet') }}</b>
                        <small>{{ __('Choose the book in the form') }}</small>
                    @endif
                </span>
            </div>
            <a href="{{ localized_url('publications') }}" class="more" style="margin-top:14px">{{ __('Browse the publications') }} <x-site.icon name="arrow" size="16" /></a>
        </div>

        @if ($bankAccounts)
            <div class="card side-card bank-card rv">
                <h3>{{ __('Bank transfer details') }}</h3>
                @if (filled(setting('ksaac.bank_holder.ar')) || filled(setting('ksaac.bank_holder.en')))
                    <p class="bank-to">{{ setting('ksaac.bank_holder.ar') }}<br><span dir="ltr">{{ setting('ksaac.bank_holder.en') }}</span></p>
                @endif
                <p class="bank-name">{{ setting('ksaac.bank_name.ar') }}<br><span dir="ltr">{{ setting('ksaac.bank_name.en') }}@if (setting('ksaac.bank_swift')) · SWIFT: {{ setting('ksaac.bank_swift') }}@endif</span></p>
                @foreach ($bankAccounts as $account)
                    <div class="bank" wire:key="bank-{{ $loop->index }}">
                        <span class="bank-cur">{{ localized_value($account['currency'] ?? null) }}</span>
                        <div class="bank-row"><small>{{ __('Account number') }}</small><b dir="ltr">{{ $account['account_number'] }}</b></div>
                        <div class="bank-row"><small>IBAN</small><b dir="ltr">{{ $account['iban'] }}</b>
                            <button type="button" class="copy" data-copy="{{ str_replace(' ', '', $account['iban']) }}" aria-label="{{ __('Copy the IBAN') }}"><x-site.icon name="link" /><span>{{ __('Copy') }}</span></button>
                        </div>
                    </div>
                @endforeach
                <span class="copied" role="status" hidden>{{ __('Copied') }}</span>
            </div>
        @endif
    </aside>
</div>
