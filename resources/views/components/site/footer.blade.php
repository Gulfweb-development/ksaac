{{-- Site footer: about blurb, link columns, contact details. --}}
<footer class="foot">
    <div class="wrap">
        <div class="foot-grid">
            <div>
                <img src="{{ Vite::asset('resources/images/site/logo/ksaac-logo.png') }}" alt="{{ __('KSAAC logo') }}" style="height:64px;width:auto;display:block" width="243" height="120" loading="lazy">
                <p class="foot-desc" style="font-size:15px;color:#33506D;margin-top:18px;max-width:340px">{{ __('A non-profit society founded in 1980 to advance knowledge in early childhood development and education in the Arab world.') }}</p>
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
                    <li class="foot-addr" style="display:flex;gap:10px;font-size:15px;color:#33506D"><x-site.icon name="pin" stroke="#1B5FAA" style="flex:none;margin-top:4px" />{{ __('Sabah Al-Salem, Block 1, Street 117, Building 447, 2nd Floor, Office 16') }}<br>{{ __('P.O. Box 23928, Safat 13100 — Kuwait') }}</li>
                    <li style="display:flex;gap:10px;font-size:15px;color:#33506D"><x-site.icon name="phone" stroke="#1B5FAA" style="flex:none;margin-top:4px" /><a href="tel:+96597960424" style="color:#33506D;direction:ltr">+965 9796 0424</a></li>
                    <li style="display:flex;gap:10px;font-size:15px;color:#33506D"><x-site.icon name="mail" stroke="#1B5FAA" style="flex:none;margin-top:4px" /><a href="mailto:info@ksaac.org" style="color:#33506D">info@ksaac.org</a></li>
                </ul>
            </div>
        </div>
        <div class="foot-bar">
            <span>{{ __('© :year Kuwait Society for the Advancement of Arab Children. All rights reserved.', ['year' => now()->year]) }}</span>
            <span class="foot-extra"><a href="https://www.jac-kw.org/" style="color:#4A6178">{{ __('Journal of Arab Children — jac-kw.org') }}</a></span>
        </div>
    </div>
</footer>
