{{-- Site header: logo + main navigation (dropdown and mobile toggle are driven by js/site/main.js). --}}
@php
    // Current page path without the /en prefix, to mark the active nav item.
    $current = preg_replace('#^en(/|$)#', '', trim(request()->path(), '/'));
    $nav = [
        ['path' => '', 'label' => __('Home')],
        ['path' => 'about', 'label' => __('About Us'), 'children' => [
            ['path' => 'about', 'label' => __('About Us'), 'icon' => 'info'],
            ['path' => 'board', 'label' => __('Board of Directors'), 'icon' => 'users'],
            ['path' => 'assembly', 'label' => __('General Assembly'), 'icon' => 'assembly'],
        ]],
        ['path' => 'publications', 'label' => __('Society Publications')],
        ['path' => 'projects', 'label' => __('Society Projects')],
        ['path' => 'events', 'label' => __('Conferences')],
        ['path' => 'library', 'label' => __('Information Center')],
        ['path' => 'kids', 'label' => __('Kids Corner'), 'tag' => __('Stories')],
        ['url' => 'https://www.jac-kw.org/', 'label' => __('Journal of Arab Children')],
        ['path' => 'contact', 'label' => __('Contact Us')],
    ];
@endphp
<header class="hdr">
    <div class="wrap hdr-in">
        <a href="{{ localized_url() }}" aria-label="{{ __('Kuwait Society for the Advancement of Arab Children — Home') }}" style="display:flex;align-items:center;flex:none">
            <img src="{{ Vite::asset('resources/images/site/logo/ksaac-logo.png') }}" alt="{{ __('KSAAC logo') }}" style="height:60px;width:auto;display:block" width="243" height="120">
        </a>
        <nav class="nav" aria-label="{{ __('Main menu') }}">
            @foreach ($nav as $item)
                @php
                    $href = $item['url'] ?? localized_url($item['path']);
                    $active = isset($item['path']) && $item['path'] === $current;
                @endphp
                @isset($item['children'])
                    <div class="dd">
                        <a href="{{ $href }}" aria-haspopup="true" @class(['on' => $active])>{{ $item['label'] }} <x-site.icon name="chevron-down" size="14" /></a>
                        <div class="dd-menu">
                            @foreach ($item['children'] as $child)
                                <a href="{{ localized_url($child['path']) }}"><span class="dd-ic" aria-hidden="true"><x-site.icon :name="$child['icon']" /></span>{{ $child['label'] }}</a>
                            @endforeach
                        </div>
                    </div>
                @else
                    <a href="{{ $href }}" @class(['on' => $active]) @if ($active) aria-current="page" @endif>{{ $item['label'] }}@isset($item['tag']) <span class="tag">{{ $item['tag'] }}</span>@endisset</a>
                @endisset
            @endforeach
        </nav>
        <button class="menu-btn" type="button" aria-label="{{ __('Open menu') }}">
            <x-site.icon name="menu" size="22" />
        </button>
    </div>
</header>
