<?php

use App\Enums\Site;
use App\Models\NewsletterSubscriber;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Home newsletter signup → NewsletterSubscriber (site ksaac). Re-subscribing an address clears its unsubscribe date;
 * the reply is the same whether or not the address was already on the list.
 */
new class extends Component
{
    public string $email = '';

    public bool $subscribed = false;

    // Page language at render time; Livewire update requests skip the site locale middleware.
    #[Locked]
    public string $locale = 'ar';

    public function mount(): void
    {
        $this->locale = app()->getLocale();
    }

    public function subscribe(): void
    {
        app()->setLocale($this->locale);

        $this->validate(['email' => ['required', 'email:rfc', 'max:255']], ['email.*' => __('Please enter a valid email address.')]);

        $key = 'newsletter:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('email', __('Too many attempts. Please try again in a few minutes.'));

            return;
        }
        RateLimiter::hit($key, 600);

        NewsletterSubscriber::updateOrCreate(
            ['site' => Site::Ksaac, 'email' => Str::lower(trim($this->email))],
            ['locale' => $this->locale, 'unsubscribed_at' => null],
        );

        $this->reset('email');
        $this->subscribed = true;
    }
};
?>

<div>
    @if ($subscribed)
        <p class="nl-ok" role="status">{{ __('Thank you — you\'re now subscribed to our newsletter.') }}</p>
    @else
        <form class="nl-form" wire:submit="subscribe" novalidate>
            <label for="nl-email" class="sr">{{ __('Email') }}</label>
            <input id="nl-email" wire:model="email" type="email" spellcheck="false" required placeholder="{{ __('Your email address') }}" autocomplete="email"
                @error('email') aria-invalid="true" aria-describedby="nl-error" @enderror>
            <button type="submit" class="btn btn-primary" style="border:0;cursor:pointer;font-family:inherit" wire:loading.attr="disabled">{{ __('Subscribe') }}</button>
        </form>
        @error('email')
            <p id="nl-error" role="alert" style="text-align:center;color:#B42318;font-size:14px;margin-top:10px">{{ $message }}</p>
        @enderror
    @endif
</div>
