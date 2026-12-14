{{-- About the Society: admin page "about" (title, short description, body, featured image), key facts, links to board and assembly. --}}
@php
    $image = media_url($page->getFirstMedia('featured')) ?? Vite::asset('resources/images/site/hero/board-members.jpg');
    $body = rich_text($page->getTranslations('content'));
@endphp
<x-layouts.site :model="$page">
    <x-site.page-hero :crumbs="[__('About Us') => null]" ring>
        <h1 class="page-title">{{ $page->title }}</h1>
        @if ($page->meta_description)
            <p class="page-sub">{{ $page->meta_description }}</p>
        @endif
    </x-site.page-hero>
    <x-site.about-tabs current="about" />

    <section class="sec" style="padding-bottom:16px">
        <div class="wrap">
            <div class="intro-grid">
                <div class="rv">
                    <span class="eyebrow">{{ __('General information') }}</span>
                    <h2 class="h2">{{ $orgName }}</h2>
                    <div class="prose">{!! $body !!}</div>
                </div>
                <div class="intro-img ph rv">
                    <img class="fill-img" src="{{ $image }}" alt="{{ __('Board of the Society') }}" fetchpriority="high">
                    <span class="ph-cap" style="position:relative">{{ __('Board of the Society') }}</span>
                </div>
            </div>
            <div class="fact-row rv">
                <div class="fact"><b>1980</b><span>{{ __('Year founded') }}</span></div>
                <div class="fact"><b>20</b><span>{{ __('Founding members') }}</span></div>
                @if ($boardCount)
                    <div class="fact"><b>{{ $boardCount }}</b><span>{{ __('Board members') }}</span></div>
                @endif
                @if ($assemblyCount)
                    <div class="fact"><b>{{ $assemblyCount }}</b><span>{{ __('General Assembly members') }}</span></div>
                @endif
            </div>
        </div>
    </section>

    <section class="sec sec-tight">
        <div class="wrap">
            <div class="center-head rv" style="margin-bottom:28px">
                <span class="eyebrow">{{ __('Learn more') }}</span>
                <h2 class="h2">{{ __('Leadership and members') }}</h2>
            </div>
            <div class="about-links">
                @foreach ([['board', 'users', __('Board of Directors'), __('Board members and their biographies')], ['assembly', 'assembly', __('General Assembly'), __('Current members and those who have passed away')]] as [$path, $icon, $label, $text])
                    <a class="card about-link rv" href="{{ localized_url($path) }}">
                        <span class="ic"><x-site.icon :name="$icon" size="22" /></span>
                        <span><b>{{ $label }}</b><small>{{ $text }}</small></span>
                        <span class="go"><x-site.icon name="arrow" /></span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
</x-layouts.site>
