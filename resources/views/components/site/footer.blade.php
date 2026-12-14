{{-- Site footer: about blurb, link columns, contact details. Text and contacts from admin → KSAAC site ($ksaac, view composer). --}}
<footer class="foot">
    <div class="wrap">
        <div class="foot-grid">
            <div>
                <img src="{{ $ksaac->logo ? Storage::url($ksaac->logo) : Vite::asset('resources/images/site/logo/ksaac-logo.png') }}" alt="{{ __('KSAAC logo') }}" style="height:64px;width:auto;display:block" width="243" height="120" loading="lazy">
                <p class="foot-desc" style="font-size:15px;color:#33506D;margin-top:18px;max-width:340px">{{ localized_value($ksaac->footer_about) }}</p>
                <x-site.social style="margin-top:20px" />
            </div>
            <div class="foot-links">
                <h2 class="foot-h">{{ __('The Society') }}</h2>
                <ul>
                    <li><a href="{{ localized_url('about') }}">{{ __('About Us') }}</a></li>
                    <li><a href="{{ localized_url('projects') }}">{{ __('Society Projects') }}</a></li>
                    <li><a href="{{ localized_url('events') }}">{{ __('Conferences') }}</a></li>
                    <li><a href="{{ localized_url('contact') }}">{{ __('Contact Us') }}</a></li>
                </ul>
            </div>
            <div class="foot-links">
                <h2 class="foot-h">{{ __('Knowledge') }}</h2>
                <ul>
                    <li><a href="{{ localized_url('publications') }}">{{ __('Society Publications') }}</a></li>
                    <li><a href="https://www.jac-kw.org/">{{ __('Journal of Arab Children') }}</a></li>
                    <li><a href="{{ localized_url('library') }}">{{ __('Information Center') }}</a></li>
                    <li><a href="{{ localized_url('kids') }}">{{ __('Kids Corner') }}</a></li>
                </ul>
            </div>
            <div class="foot-contact">
                <h2 class="foot-h">{{ __('Get in touch') }}</h2>
                <ul style="gap:14px">
                    @if ($address = localized_value($ksaac->address))
                        <li class="foot-addr" style="display:flex;gap:10px;font-size:15px;color:#33506D"><x-site.icon name="pin" stroke="#1B5FAA" style="flex:none;margin-top:4px" /><span>{!! nl2br(e($address)) !!}</span></li>
                    @endif
                    @if ($ksaac->phone)
                        <li style="display:flex;gap:10px;font-size:15px;color:#33506D"><x-site.icon name="phone" stroke="#1B5FAA" style="flex:none;margin-top:4px" /><a href="tel:{{ preg_replace('/[^\d+]/', '', $ksaac->phone) }}" style="color:#33506D;direction:ltr">{{ $ksaac->phone }}</a></li>
                    @endif
                    @if ($ksaac->email)
                        <li style="display:flex;gap:10px;font-size:15px;color:#33506D"><x-site.icon name="mail" stroke="#1B5FAA" style="flex:none;margin-top:4px" /><a href="mailto:{{ $ksaac->email }}" style="color:#33506D">{{ $ksaac->email }}</a></li>
                    @endif
                </ul>
            </div>
        </div>
        <div class="foot-bar">
            <span>{{ localized_value($ksaac->copyright) }}</span>
            <span class="foot-extra"><a href="https://www.jac-kw.org/" style="color:#4A6178">{{ __('Journal of Arab Children — jac-kw.org') }}</a></span>
        </div>
    </div>
</footer>
