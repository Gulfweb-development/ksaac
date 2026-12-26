{{-- Social + email icon links (utility bar and footer) from admin → Social links (site KSAAC) and KSAAC site email. --}}
@php
    $glyphs = ['x' => 'X', 'facebook' => 'f', 'instagram' => 'IG', 'linkedin' => 'in', 'youtube' => 'YT', 'pinterest' => 'P', 'whatsapp' => 'WA', 'telegram' => 'TG', 'tiktok' => 'TT'];
@endphp
<div {{ $attributes->class('soc') }}>
    @foreach ($socialLinks as $link)
        <a href="{{ $link->url }}" aria-label="{{ $link->platform->getLabel() }}" rel="noopener"><span aria-hidden="true">{{ $glyphs[$link->platform->value] ?? '•' }}</span></a>
    @endforeach
    @if ($ksaac->email)
        <a href="mailto:{{ $ksaac->email }}" aria-label="{{ __('Email') }}"><x-site.icon name="mail" size="15" /></a>
    @endif
</div>
