{{-- Publications list: category sidebar, search + sort (server-side, kept across pages; typing/sorting updates results live via data-live-search in js/site/pages.js), paginated. --}}
<x-layouts.site :title="__('Society Publications')" :description="__('Peer-reviewed books and studies on education and childhood, from the Society\'s series and research projects.')">
    <x-site.page-hero :crumbs="[__('Society Publications') => null]" ring>
        <h1 class="page-title">{{ __('Society Publications') }}</h1>
        <p class="page-sub">{{ __('Peer-reviewed books and studies on education and childhood, from the Society\'s series and research projects.') }}</p>
    </x-site.page-hero>
    <h2 class="sr-only">{{ __('Publications list') }}</h2>

    @php($filtered = $search !== '' || $category)
    <section class="sec sec-tight">
        <div class="wrap pub-layout">
            <aside class="pub-side">
                <div class="card catcard" data-live-part="categories">
                    <h2 class="side-title">{{ __('Categories') }}</h2>
                    <div class="catlist" role="group" aria-label="{{ __('Publication categories') }}">
                        <a @class(['catbtn', 'on' => ! $category]) href="{{ request()->fullUrlWithoutQuery(['category', 'page']) }}" @if (! $category) aria-current="true" @endif><span>{{ __('All publications') }}</span><span class="n">{{ $total }}</span></a>
                        @foreach ($categories as $item)
                            <a @class(['catbtn', 'on' => $category?->is($item), 'is-empty' => ! $item->publications_count]) href="{{ request()->fullUrlWithQuery(['category' => $item->slug, 'page' => null]) }}" @if ($category?->is($item)) aria-current="true" @endif><span>{{ $item->name }}</span><span class="n">{{ $item->publications_count }}</span></a>
                        @endforeach
                    </div>
                </div>
                <div class="card catcard buy-note">
                    <h2 class="side-title">{{ __('Purchase request') }}</h2>
                    <p>{{ __('Choose the book, transfer its price to the Society\'s account, then send the form with the deposit receipt.') }}</p>
                    <a href="{{ localized_url('purchase') }}" class="more">{{ __('Purchase request form') }} <x-site.icon name="arrow" size="16" /></a>
                </div>
            </aside>

            <div class="pub-main">
                <form class="ptoolbar" method="get" action="{{ localized_url('publications') }}" role="search" data-live-search>
                    <label class="fsearch">
                        <span class="sr">{{ __('Search the publications') }}</span>
                        <x-site.icon name="search" />
                        <input type="search" name="q" value="{{ $search }}" autocomplete="off" maxlength="100" placeholder="{{ __('Search by book title or author…') }}">
                    </label>
                    @if ($category)
                        <input type="hidden" name="category" value="{{ $category->slug }}">
                    @endif
                    {{-- Sort: site dropdown (.dd, opens on hover/focus like the header menus); links keep search + category. Replaced on live search so they carry the typed text. --}}
                    @php($sorts = ['newest' => __('Newest first'), 'oldest' => __('Oldest first'), 'title' => __('Title (A–Z)')])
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
                        <p class="result-line" role="status">{{ __('Showing :count publications', ['count' => $publications->total()]) }}</p>
                        @if ($filtered)
                            <a class="clear-filters" href="{{ localized_url('publications') }}">{{ __('Clear filters') }}</a>
                        @endif
                    </div>
                    @if ($publications->isNotEmpty())
                        <div class="books">
                            @foreach ($publications as $publication)
                                <x-site.publication-card :publication="$publication" />
                            @endforeach
                        </div>
                    @else
                        <div class="empty show" role="status">
                            <strong>{{ __('No publications to show here') }}</strong>
                            @if ($filtered)
                                <p>{{ __('No publications match this view. Try another word or a different category.') }}</p>
                                <a href="{{ localized_url('publications') }}" class="btn btn-ghost" style="margin-top:10px">{{ __('Show all publications') }}</a>
                            @endif
                        </div>
                    @endif
                    {{ $publications->onEachSide(1)->links('components.site.pagination') }}
                </div>
            </div>
        </div>
    </section>
</x-layouts.site>
