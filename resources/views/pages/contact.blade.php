{{-- Contact page: contact details (KSAAC website settings), social links (admin → Social links), the Livewire message form (components/site/⚡contact-form), map. --}}
@php
    $colors = ['x' => '#0F1419', 'facebook' => '#1467D6', 'instagram' => '#B1306E', 'linkedin' => '#0A66C2', 'youtube' => '#CC0000', 'pinterest' => '#E60023', 'whatsapp' => '#0F7A55', 'telegram' => '#1C7EB5', 'tiktok' => '#0F1419'];
    $glyphs = ['x' => 'X', 'facebook' => 'f', 'instagram' => 'IG', 'linkedin' => 'in', 'youtube' => 'YT', 'pinterest' => 'P', 'whatsapp' => 'WA', 'telegram' => 'TG', 'tiktok' => 'TT'];
    $address = localized_value($ksaac->address);
@endphp
<x-layouts.site :title="__('Contact Us')" :description="__('We are glad to hear from you with questions, publication orders and taking part in the Society\'s activities.')">
    <x-site.page-hero :crumbs="[__('Contact Us') => null]" ring>
        <h1 class="page-title">{{ __('Contact Us') }}</h1>
        <p class="page-sub">{{ __('We are glad to hear from you with questions, publication orders and taking part in the Society\'s activities.') }}</p>
    </x-site.page-hero>

    <section class="sec sec-tight">
        <div class="wrap">
            <div class="contact-grid">
                <div class="cinfo">
                    <h2 class="sr-only">{{ __('Contact details') }}</h2>
                    @if ($address)
                        <div class="card ccard rv"><span class="ic"><x-site.icon name="pin" size="22" /></span><div><h3>{{ __('Our address') }}</h3><p>{!! nl2br(e($address)) !!}</p></div></div>
                    @endif
                    @if ($ksaac->phone)
                        <div class="card ccard rv"><span class="ic"><x-site.icon name="phone" size="22" /></span><div><h3>{{ __('Phone') }}</h3><a href="tel:{{ preg_replace('/[^0-9+]/', '', $ksaac->phone) }}" dir="ltr">{{ $ksaac->phone }}</a></div></div>
                    @endif
                    @if ($ksaac->email)
                        <div class="card ccard rv"><span class="ic"><x-site.icon name="mail" size="22" /></span><div><h3>{{ __('Email address') }}</h3><a href="mailto:{{ $ksaac->email }}">{{ $ksaac->email }}</a></div></div>
                    @endif
                    @if ($socialLinks->isNotEmpty())
                        <div class="card ccard rv" style="flex-direction:column;align-items:stretch"><h3>{{ __('Follow us on social media') }}</h3>
                            <div class="soc-color">
                                @foreach ($socialLinks as $link)
                                    <a href="{{ $link->url }}" rel="noopener" style="background:{{ $colors[$link->platform->value] ?? '#1B5FAA' }}"><span class="m" aria-hidden="true">{{ $glyphs[$link->platform->value] ?? '•' }}</span>{{ __('social.'.$link->platform->value) }}</a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
                <livewire:site.contact-form />
            </div>
            {{-- shortcut: fixed map query from the approved design; add a settings field if the office moves. --}}
            <div class="map rv">
                <iframe title="{{ __('The Society\'s location on the map') }}" src="https://maps.google.com/maps?q=Sabah%20Al%20Salem%20Block%201%20Street%20117%20Kuwait&amp;z=15&amp;output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
            </div>
        </div>
    </section>
</x-layouts.site>
