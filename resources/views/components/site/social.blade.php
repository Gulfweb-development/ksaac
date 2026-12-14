{{-- Social + email icon links (utility bar and footer). --}}
<div {{ $attributes->class('soc') }}>
    <a href="https://twitter.com/KSAAC1" aria-label="X"><span aria-hidden="true">X</span></a>
    <a href="https://www.facebook.com/pages/KSAAC/325315564313868" aria-label="{{ __('Facebook') }}"><span aria-hidden="true">f</span></a>
    <a href="http://www.pinterest.com/ksaac202020/" aria-label="{{ __('Pinterest') }}"><span aria-hidden="true">P</span></a>
    <a href="https://www.linkedin.com/pulse/activities/ksaac-ksaac+0_2mUZ4GyvTH9K002uR8XN1C" aria-label="{{ __('LinkedIn in') }}"><span aria-hidden="true">in</span></a>
    <a href="mailto:info@ksaac.org" aria-label="{{ __('Email') }}"><x-site.icon name="mail" size="15" /></a>
</div>
