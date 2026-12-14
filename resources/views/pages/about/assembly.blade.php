{{-- General Assembly members and deceased members (admin → Website settings → General Assembly). --}}
<x-layouts.site :title="__('General Assembly')" :description="trans_choice(':count members of the General Assembly of the Kuwait Society for the Advancement of Arab Childhood.', count($members))">
    <x-site.page-hero :crumbs="[__('About Us') => localized_url('about'), __('General Assembly') => null]" ring>
        <h1 class="page-title">{{ __('General Assembly') }}</h1>
        @if ($members)
            <p class="page-sub">{{ trans_choice(':count members of the General Assembly of the Kuwait Society for the Advancement of Arab Childhood.', count($members)) }}</p>
        @endif
    </x-site.page-hero>
    <h2 class="sr-only h2fix">{{ __('List of General Assembly members') }}</h2>
    <x-site.about-tabs current="assembly" />

    <section class="sec sec-tight">
        <div class="wrap">
            @if ($members)
                <ul class="names rv">
                    @foreach ($members as $member)
                        <li>
                            <span class="num">{{ $loop->iteration }}</span>
                            <span>@if ($title = localized_value($member['title'] ?? null))<span class="t">{{ $title }}</span>@endif{{ localized_value($member['name'] ?? null) }}</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="empty show" role="status"><strong>{{ __('No members listed yet') }}</strong></div>
            @endif

            @if ($deceased)
                <div class="memorial rv">
                    <h3>
                        <span style="color:#6A7F93"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 7a3 3 0 1 1 3 3 3 3 0 1 1-3 3 3 3 0 1 1-3-3 3 3 0 1 1 3-3z"/><circle cx="12" cy="10" r="1.2"/><path d="M12 13v8"/></svg></span>
                        {{ __('Members who have passed away — may God have mercy on them') }}
                    </h3>
                    <ul>
                        @foreach ($deceased as $member)
                            <li>{{ localized_value($member['name'] ?? null) }} @if (filled($member['year'] ?? null))<span>{{ $member['year'] }}</span>@endif</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </section>
</x-layouts.site>
