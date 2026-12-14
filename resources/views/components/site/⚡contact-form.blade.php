<?php

use App\Enums\Site;
use App\Models\ContactMessage;
use App\Notifications\ContactMessageReceived;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Contact page form. Saves a ContactMessage (admin → Contact messages) and emails the society (KSAAC website settings email).
 */
new class extends Component
{
    /** Subject choices (English keys); saved in Arabic so the admin list reads the same whatever the page language. */
    public const SUBJECTS = ['General enquiry', 'Publication purchase request', 'Conferences and events', 'Arab Childhood Journal', 'Other'];

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $subject = self::SUBJECTS[0];

    public string $message = '';

    public bool $sent = false;

    // Page language at render time; Livewire update requests skip the site locale middleware.
    #[Locked]
    public string $locale = 'ar';

    public function mount(): void
    {
        $this->locale = app()->getLocale();
    }

    public function submit(): void
    {
        app()->setLocale($this->locale);

        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+()\-\s]{6,}$/'],
            'subject' => ['required', 'in:'.implode(',', self::SUBJECTS)],
            'message' => ['required', 'string', 'max:5000'],
        ], [
            'phone.regex' => __('Please enter a valid phone number.'),
            'email.*' => __('Please enter a valid email address.'),
            'subject.*' => __('Please choose a subject.'),
            '*.required' => __('This field is required.'),
            '*.max' => __('This text is too long.'),
        ]);

        $key = 'contact:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('name', __('Too many attempts. Please try again in a few minutes.'));

            return;
        }
        RateLimiter::hit($key, 600);

        $message = ContactMessage::create([
            'site' => Site::Ksaac,
            'name' => trim($this->name),
            'email' => trim($this->email),
            'phone' => trim($this->phone) ?: null,
            'subject' => __($this->subject, [], 'ar'),
            'message' => trim($this->message),
        ]);

        // The message is saved either way; a mail failure must not lose it or show the visitor an error.
        if ($to = setting('ksaac.email')) {
            try {
                Notification::route('mail', $to)->notify((new ContactMessageReceived($message))->locale('ar'));
            } catch (Throwable $e) {
                report($e);
            }
        }

        $this->reset('name', 'email', 'phone', 'subject', 'message');
        $this->sent = true;
    }
};
?>

<div class="card form-card rv">
    <h2>{{ __('Send us a message') }}</h2>
    @if ($sent)
        <p class="form-ok" role="status">{{ __('Thank you for contacting us. We have received your message and will reply as soon as possible.') }}</p>
    @else
        <p class="form-note" style="margin-top:6px">{!! __('Fields marked with :mark are required.', ['mark' => '<span style="color:#B4232F">*</span>']) !!}</p>
        <form class="cform" wire:submit="submit" novalidate>
            <div class="form-grid">
                <x-site.form-field name="name" :label="__('Your name')" required>
                    <input id="f-name" wire:model="name" type="text" autocomplete="name" required>
                </x-site.form-field>
                <x-site.form-field name="email" :label="__('Email address')" required>
                    <input id="f-email" wire:model="email" type="email" autocomplete="email" dir="ltr" required spellcheck="false">
                </x-site.form-field>
                <x-site.form-field name="phone" :label="__('Phone number')">
                    <input id="f-phone" wire:model="phone" type="tel" autocomplete="tel" dir="ltr">
                </x-site.form-field>
                <x-site.form-field name="subject" :label="__('Subject')">
                    <select id="f-subject" wire:model="subject">
                        @foreach ($this::SUBJECTS as $option)
                            <option value="{{ $option }}">{{ __($option) }}</option>
                        @endforeach
                    </select>
                </x-site.form-field>
                <x-site.form-field name="message" :label="__('Message')" required full>
                    <textarea id="f-message" wire:model="message" required></textarea>
                </x-site.form-field>
            </div>
            <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap;margin-top:20px">
                <button type="submit" class="btn btn-primary" style="border:0;cursor:pointer;font-family:inherit" wire:loading.attr="disabled">{{ __('Send the message') }} <x-site.icon name="arrow" /></button>
            </div>
        </form>
    @endif
</div>
