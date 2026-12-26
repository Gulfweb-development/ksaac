{{-- Tabs between the About pages. $current: about | board | assembly. --}}
@props(['current'])
<nav class="about-tabs" aria-label="{{ __('About the Society sections') }}">
    <div class="wrap">
        <div class="chips">
            @foreach (['about' => __('About Us'), 'board' => __('Board of Directors'), 'assembly' => __('General Assembly')] as $path => $label)
                <a href="{{ localized_url($path) }}" @class(['fchip', 'on' => $current === $path]) @if ($current === $path) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </div>
    </div>
</nav>
