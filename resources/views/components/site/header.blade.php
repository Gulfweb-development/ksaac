{{-- Site header: logo + main navigation from admin → Menu items (site KSAAC, two levels). Dropdown and mobile toggle: js/site/main.js. $menu, $ksaac come from the view composer in AppServiceProvider. --}}
@php
    // Current page path without the /en prefix, to mark the active nav item.
    $current = preg_replace('#^en(/|$)#', '', trim(request()->path(), '/'));
    // A section stays active on its detail pages (news → news/{slug}); the home link only on home.
    $isActive = fn ($item) => $item->url && str_starts_with($item->url, '/')
        && (($path = trim($item->url, '/')) === $current || ($path !== '' && str_starts_with($current, $path.'/')));
    $target = fn ($item) => $item->open_in_new_tab ? 'target="_blank" rel="noopener"' : '';
@endphp
<header class="hdr">
    <div class="wrap hdr-in">
        <a href="{{ localized_url() }}" aria-label="{{ __('Kuwait Society for the Advancement of Arab Children — Home') }}" style="display:flex;align-items:center;flex:none">
            <img src="{{ $ksaac->logo ? Storage::url($ksaac->logo) : Vite::asset('resources/images/site/logo/ksaac-logo.png') }}" alt="{{ __('KSAAC logo') }}" style="height:72px;width:auto;display:block" width="520" height="244">
        </a>
        <nav class="nav" aria-label="{{ __('Main menu') }}">
            @foreach ($menu as $item)
                @php($children = $item->children->filter(fn ($child) => $child->is_active && $child->url))
                @if ($children->isNotEmpty())
                    <div class="dd">
                        <a href="{{ site_link($item->url) ?? '#' }}" aria-haspopup="true" @class(['on' => $isActive($item)]) {!! $target($item) !!}>{{ $item->label }} <x-site.icon name="chevron-down" size="14" /></a>
                        <div class="dd-menu">
                            @foreach ($children as $child)
                                <a href="{{ site_link($child->url) }}" {!! $target($child) !!}>@if ($child->icon)<span class="dd-ic" aria-hidden="true"><x-site.icon :name="$child->icon" /></span>@endif{{ $child->label }}</a>
                            @endforeach
                        </div>
                    </div>
                @else
                    <a href="{{ site_link($item->url) }}" @class(['on' => $isActive($item)]) @if ($isActive($item)) aria-current="page" @endif {!! $target($item) !!}>{{ $item->label }}@if ($item->badge) <span class="tag">{{ $item->badge }}</span>@endif</a>
                @endif
            @endforeach
        </nav>
        <button class="menu-btn" type="button" aria-label="{{ __('Open menu') }}">
            <x-site.icon name="menu" size="22" />
        </button>
    </div>
</header>
