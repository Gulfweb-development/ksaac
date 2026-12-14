{{-- Board of directors (admin → Board Members, in admin order). Members with a biography get a full card (first five points, the rest folded); the others a compact card. The first member is the chair. --}}
@php
    [$full, $compact] = $members->partition(fn ($member) => $member->bioPoints());
    $chairId = $members->first()?->id;
@endphp
<x-layouts.site :title="__('Board of Directors')" :description="__('Members of the board of the Kuwait Society for the Advancement of Arab Childhood and their careers.')">
    <x-site.page-hero :crumbs="[__('About Us') => localized_url('about'), __('Board of Directors') => null]" ring>
        <h1 class="page-title">{{ __('Board of Directors') }}</h1>
        <p class="page-sub">{{ __('Members of the board of the Kuwait Society for the Advancement of Arab Childhood and their careers.') }}</p>
    </x-site.page-hero>
    <x-site.about-tabs current="board" />

    <section class="sec sec-tight">
        <div class="wrap">
            @if ($full->isNotEmpty())
                <div class="board-full">
                    @foreach ($full as $member)
                        @php([$shown, $more] = [array_slice($member->bioPoints(), 0, 5), array_slice($member->bioPoints(), 5)])
                        <article @class(['card bmember rv', 'chair' => $member->id === $chairId]) id="member-{{ $member->id }}">
                            @include('pages.about.partials.board-photo')
                            <div class="binfo">
                                @if ($member->position)<span class="role">{{ $member->position }}</span>@endif
                                <h2>{{ $member->name }}</h2>
                                @if ($member->summary)<p class="bsum">{{ $member->summary }}</p>@endif
                                <ul class="bio">@foreach ($shown as $point)<li>{{ $point }}</li>@endforeach</ul>
                                @if ($more)
                                    <details class="bio-more">
                                        <summary><span class="open">{{ __('Show full biography') }}</span><span class="close">{{ __('Hide') }}</span></summary>
                                        <ul class="bio">@foreach ($more as $point)<li>{{ $point }}</li>@endforeach</ul>
                                    </details>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
            @if ($compact->isNotEmpty())
                <div class="board-compact">
                    @foreach ($compact as $member)
                        <article class="card bcompact rv" id="member-{{ $member->id }}">
                            @include('pages.about.partials.board-photo')
                            <div class="binfo">
                                @if ($member->position)<span class="role">{{ $member->position }}</span>@endif
                                <h2>{{ $member->name }}</h2>
                                @if ($member->summary)<p class="bsum">{{ $member->summary }}</p>@endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
            @if ($members->isEmpty())
                <div class="empty show" role="status"><strong>{{ __('No board members yet') }}</strong></div>
            @endif
        </div>
    </section>
</x-layouts.site>
