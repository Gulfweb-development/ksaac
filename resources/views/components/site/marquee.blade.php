{{-- Endless scrolling strip. The slot is rendered twice so the CSS loop (translateX -50% → 0) has no gap. --}}
@props(['label', 'fast' => false])
<div class="marquee" aria-label="{{ $label }}">
    <div @class(['track', 'fast' => $fast])>
        {{ $slot }}
        {{ $slot }}
    </div>
</div>
