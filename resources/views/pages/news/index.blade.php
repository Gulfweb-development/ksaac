{{-- News list: search + year chips (server-side, kept across pages; typing updates results live via data-live-search in js/site/pages.js), newest first, paginated. The first page leads with a wide card. --}}
<x-layouts.site :title="__('Society News')" :description="__('The Society\'s participations, meetings and tributes to pioneers of Arab childhood.')">
    <x-site.page-hero :crumbs="[__('News') => null]" ring>
        <h1 class="page-title">{{ __('Society News') }}</h1>
        <p class="page-sub">{{ __('The Society\'s participations, meetings and tributes to pioneers of Arab childhood.') }}</p>
    </x-site.page-hero>

    <section class="sec sec-tight">
        <div class="wrap">
            <form class="toolbar" method="get" action="{{ localized_url('news') }}" role="search" data-live-search>
                <label class="fsearch">
                    <span class="sr">{{ __('Search the news') }}</span>
                    <x-site.icon name="search" />
                    <input type="search" name="q" value="{{ $search }}" autocomplete="off" maxlength="100" placeholder="{{ __('Search the news…') }}">
                </label>
                @if ($year)
                    <input type="hidden" name="year" value="{{ $year }}">
                @endif
                @if ($years->isNotEmpty())
                    <div class="chips" role="group" aria-label="{{ __('Filter by year') }}" data-live-part="chips">
                        <a @class(['fchip', 'on' => ! $year]) href="{{ request()->fullUrlWithoutQuery(['year', 'page']) }}" @if (! $year) aria-current="true" @endif>{{ __('All') }}</a>
                        @foreach ($years as $item)
                            <a @class(['fchip', 'on' => $year === $item]) href="{{ request()->fullUrlWithQuery(['year' => $item, 'page' => null]) }}" @if ($year === $item) aria-current="true" @endif>{{ $item }}</a>
                        @endforeach
                    </div>
                @endif
            </form>

            <div data-live-part="results">
                @php($filtered = $search !== '' || $year)
                @if ($news->total())
                    <p class="result-line" role="status">{{ __('Showing :count news', ['count' => $news->total()]) }}</p>
                @endif

                @php($items = collect($news->items()))
                @if ($news->onFirstPage() && $items->isNotEmpty())
                    <x-site.news-card :news="$items->first()" :latest="! $filtered" featured />
                    @php($items = $items->skip(1))
                @endif
                @if ($items->isNotEmpty())
                    <div class="ngrid">
                        @foreach ($items as $item)
                            <x-site.news-card :news="$item" />
                        @endforeach
                    </div>
                @elseif ($news->isEmpty())
                    <div class="empty show" role="status">
                        @if ($filtered)
                            <strong>{{ __('No matching news') }}</strong>
                            <p>{{ __('Try another word or choose a different year.') }}</p>
                            <a href="{{ localized_url('news') }}" class="btn btn-ghost" style="margin-top:10px">{{ __('Show all news') }}</a>
                        @else
                            <strong>{{ __('No news yet') }}</strong>
                        @endif
                    </div>
                @endif
                {{ $news->onEachSide(1)->links('components.site.pagination') }}
            </div>
        </div>
    </section>
</x-layouts.site>
