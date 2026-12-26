{{-- Inline SVG icons from the design. Usage: <x-site.icon name="arrow" size="18" /> (extra attributes are merged onto <svg>). --}}
@props(['name', 'size' => 18])
@php
    // name => [inner SVG, default stroke-width]; 'fill' icons are solid shapes.
    $icons = [
        'arrow' => ['<path d="M19 12H5M11 6l-6 6 6 6"/>', 2],
        'prev' => ['<path d="m9 6 6 6-6 6"/>', 2],
        'next' => ['<path d="m15 6-6 6 6 6"/>', 2],
        'chevron-down' => ['<path d="m6 9 6 6 6-6"/>', 2],
        'close' => ['<path d="M6 6l12 12M18 6 6 18"/>', 2],
        'menu' => ['<path d="M4 7h16M4 12h16M4 17h10"/>', 2],
        'search' => ['<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>', 2],
        'sliders' => ['<path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M20 18h0"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/>', 2],
        'globe' => ['<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3.2 3 14.8 0 18M12 3c-3 3.2-3 14.8 0 18"/>', 1.8],
        'mail' => ['<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>', 1.8],
        'phone' => ['<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>', 1.8],
        'share' => ['<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 13.5 6.8 4M15.4 6.5l-6.8 4"/>', 1.8],
        'link' => ['<path d="M10 14a5 5 0 0 0 7 0l3-3a5 5 0 0 0-7-7l-1 1M14 10a5 5 0 0 0-7 0l-3 3a5 5 0 0 0 7 7l1-1"/>', 1.8],
        'print' => ['<path d="M6 9V3h12v6"/><rect x="6" y="14" width="12" height="7" rx="1"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>', 1.8],
        'upload' => ['<path d="M12 16V4M7 9l5-5 5 5M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/>', 1.8],
        'calendar' => ['<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>', 1.8],
        'pin' => ['<path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>', 1.8],
        'info' => ['<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>', 1.8],
        'users' => ['<circle cx="9" cy="8" r="3"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6"/><circle cx="17" cy="9" r="2.5"/><path d="M16 14.2c2.8.4 5 2.8 5 5.8"/>', 1.8],
        'assembly' => ['<circle cx="12" cy="7" r="3"/><circle cx="5" cy="10" r="2"/><circle cx="19" cy="10" r="2"/><path d="M7 20c0-2.8 2.2-5 5-5s5 2.2 5 5M2 19c0-2 1.3-3.6 3-4M22 19c0-2-1.3-3.6-3-4"/>', 1.8],
        'target' => ['<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/>', 1.8],
        'building' => ['<path d="M3 20h18M5 20V10l7-5 7 5v10M9 20v-6h6v6"/>', 1.7],
        'school' => ['<path d="M4 19V8l8-4 8 4v11M9 19v-5h6v5M3 19h18"/>', 1.7],
        'pause' => ['<path d="M9 5v14M15 5v14"/>', 2.4],
        'store' => ['<path d="M5 3.5v17l14-8.5z"/>', 1.8],
        'play' => ['<path d="M7 4.5v15l12-7.5z"/>', 'fill'],
        'book' => ['<path d="M2 5.5C4.5 4.3 8 4.3 12 6.5c4-2.2 7.5-2.2 10-1v13c-2.5-1.2-6-1.2-10 1-4-2.2-7.5-2.2-10-1z"/><path d="M12 6.5v13"/>', 1.7],
        'heart' => ['<path d="M12 21s-8-5.2-8-11a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 10c0 5.8-8 11-8 11z"/>', 1.8],
        'expand' => ['<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>', 2],
    ];
    [$svg, $stroke] = $icons[$name];
@endphp
@if ($stroke === 'fill')
    <svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" {{ $attributes }}>{!! $svg !!}</svg>
@else
    <svg {{ $attributes->merge(['stroke' => 'currentColor', 'stroke-width' => $stroke]) }} width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $svg !!}</svg>
@endif
