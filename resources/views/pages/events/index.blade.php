{{-- Conferences & events list: search + sort (server-side, kept across pages; typing updates results live via data-live-search in js/site/pages.js), paginated. Undated conferences show "From the Society's archive" in the date column. --}}
<x-layouts.site :title="__('Conferences & Events')" :description="__('Forums, conferences and workshops bringing together researchers, educators and everyone who cares about Arab childhood.')">
    <x-site.page-hero :crumbs="[__('Conferences & Events') => null]" ring>
        <h1 class="page-title">{{ __('Conferences & Events') }}</h1>
        <p class="page-sub">{{ __('Forums, conferences and workshops bringing together researchers, educators and everyone who cares about Arab childhood.') }}</p>
    </x-site.page-hero>
    <h2 class="sr-only">{{ __('Conferences and events list') }}</h2>

    <section class="sec sec-tight">
        <div class="wrap">
            <form class="ptoolbar" method="get" action="{{ localized_url('events') }}" role="search" data-live-search>
                <label class="fsearch">
                    <span class="sr">{{ __('Search the events') }}</span>
                    <x-site.icon name="search" />
                    <input type="search" name="q" value="{{ $search }}" autocomplete="off" maxlength="100" placeholder="{{ __('Search by event name or place…') }}">
                </label>
                @php($sorts = ['newest' => __('Newest first'), 'oldest' => __('Oldest first'), 'title' => __('Name (A–Z)')])
                <input type="hidden" name="sort" value="{{ $sort }}">
                <div class="fsort dd" data-live-part="sort">
                    <span>{{ __('Sort by') }}</span>
                    <button type="button" class="fsort-btn" aria-haspopup="true">{{ $sorts[$sort] }} <x-site.icon name="chevron-down" size="16" /></button>
                    <div class="dd-menu">
                        @foreach ($sorts as $value => $label)
                            <a @class(['on' => $sort === $value]) href="{{ request()->fullUrlWithQuery(['sort' => $value, 'page' => null]) }}" @if ($sort === $value) aria-current="true" @endif>{{ $label }}</a>
                        @endforeach
                    </div>
                </div>
            </form>

            <div data-live-part="results">
                <div class="pmeta-row">
                    <p class="result-line" role="status">{{ __('Showing :count events', ['count' => $conferences->total()]) }}</p>
                    @if ($search !== '')
                        <a class="clear-filters" href="{{ localized_url('events') }}">{{ __('Clear search') }}</a>
                    @endif
                </div>

                @if ($conferences->isNotEmpty())
                    <div class="elist">
                        @foreach ($conferences as $conference)
                            @php($url = localized_url('events/'.$conference->slug))
                            @php([$start, $end] = [$conference->starts_on, $conference->ends_on])
                            @php($range = $start && $end && $end->gt($start) && $end->isSameMonth($start))
                            <article class="card ecard">
                                <div class="edate">
                                    @if ($start)
                                        <b @class(['range' => $range])>{{ $range ? $start->format('j').'–'.$end->format('j') : $start->format('j') }}</b>
                                        <span>{{ $start->translatedFormat('F') }}</span>
                                        <small>{{ $start->year }}</small>
                                    @else
                                        <span class="tbd">{{ __('From the Society\'s archive') }}</span>
                                    @endif
                                </div>
                                @if ($image = media_url($conference->getFirstMedia('image')))
                                    <a class="eimg" href="{{ $url }}" aria-label="{{ $conference->title }}"><img src="{{ $image }}" alt="" loading="lazy" decoding="async"></a>
                                @else
                                    <a class="eimg icon" href="{{ $url }}" tabindex="-1" aria-hidden="true"><x-site.icon name="building" size="40" /></a>
                                @endif
                                <div class="ebody">
                                    <h3><a href="{{ $url }}" style="color:inherit">{{ $conference->title }}</a></h3>
                                    @if ($conference->venue)
                                        <div class="nmeta"><span><x-site.icon name="pin" size="15" />{{ $conference->venue }}</span></div>
                                    @endif
                                    @if ($conference->summary)
                                        <p>{{ $conference->summary }}</p>
                                    @endif
                                    <a href="{{ $url }}" class="more" style="margin-top:auto">{{ __('Event details') }} <x-site.icon name="arrow" size="16" /></a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="empty show" role="status">
                        @if ($search !== '')
                            <strong>{{ __('No matching events') }}</strong>
                            <p>{{ __('Try another search word.') }}</p>
                            <a href="{{ localized_url('events') }}" class="btn btn-ghost" style="margin-top:10px">{{ __('Show all events') }}</a>
                        @else
                            <strong>{{ __('No events yet') }}</strong>
                        @endif
                    </div>
                @endif
                {{ $conferences->onEachSide(1)->links('components.site.pagination') }}
            </div>
        </div>
    </section>
</x-layouts.site>
