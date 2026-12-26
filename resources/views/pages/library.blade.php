{{-- Information center: catalogue search (LibraryController). Quick and advanced tabs are links (?mode=adv), so both work without JS; quick search updates live (data-live-search). --}}
@php
    // Suggested topics stay in Arabic: the catalogue is mostly Arabic, so English words would rarely match.
    $topics = ['ما قبل المدرسة', 'أدب الأطفال', 'اللغة', 'الإعاقة', 'الحرب', 'القياس', 'التربية', 'الإبداع'];
    $words = $fields->flatMap(fn ($value) => preg_split('/\s+/u', $value))->filter(fn ($word) => mb_strlen($word) > 1)->unique()->values();
    // Escaped text with the searched words highlighted.
    $mark = fn (?string $text) => $words->isEmpty() ? e($text) : preg_replace('/('.$words->map(fn ($word) => preg_quote(e($word), '/'))->implode('|').')/iu', '<mark>$1</mark>', e($text));
    $url = localized_url('library');
    $sectionNames = ['publications' => __('Society Publications'), 'projects' => __('Society Projects'), 'news' => __('News'), 'events' => __('Conferences'), 'kids' => __('Kids Corner')];
    // Params a form does not show stay as hidden inputs, so a header-panel search keeps its filters.
    $hidden = fn (array $shown) => collect(request()->only(['q', 'subject', 'author', 'title', 'publisher', 'section', 'from', 'to']))->except($shown)->filter(fn ($value) => is_string($value) && $value !== '');
    $filterText = collect([
        $filters->has('section') ? $sectionNames[$filters['section']] : null,
        $filters->has('from') || $filters->has('to') ? __('Years :from–:to', ['from' => $filters->get('from', '…'), 'to' => $filters->get('to', '…')]) : null,
    ])->filter()->implode(' · ');
@endphp
<x-layouts.site :title="__('Information Center')" :description="__('Search the catalogue of the Society\'s publications and studies by keyword, subject, author, book title or publisher.')">
    <x-site.page-hero :crumbs="[__('Information Center') => null]" ring>
        <h1 class="page-title">{{ __('Information Center') }}</h1>
        <p class="page-sub">{{ __('Search the catalogue of the Society\'s publications and studies by keyword, subject, author, book title or publisher.') }}</p>
    </x-site.page-hero>

    <section class="sec sec-tight">
        <div class="wrap lib">
            <div class="card lib-search rv">
                <div class="lib-tabs" aria-label="{{ __('Search type') }}">
                    <a href="{{ $url }}" @class(['lib-tab', 'on' => ! $advanced]) @if (! $advanced) aria-current="page" @endif>{{ __('Quick search') }}</a>
                    <a href="{{ $url }}?mode=adv" @class(['lib-tab', 'on' => $advanced]) @if ($advanced) aria-current="page" @endif>{{ __('Advanced search') }}</a>
                </div>
                @if ($advanced)
                    <form class="lib-form" method="get" action="{{ $url }}" role="search">
                        <input type="hidden" name="mode" value="adv">
                        @foreach ($hidden(['subject', 'author', 'title', 'publisher']) as $name => $value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach
                        <div class="form-grid">
                            @foreach (['subject' => [__('Subject'), 'الطفولة والإبداع'], 'author' => [__('Author name'), 'فريال الشلبي'], 'title' => [__('Book title'), 'السنوات الثلاث الأولى'], 'publisher' => [__('Publisher name'), 'الجمعية الكويتية']] as $name => [$label, $example])
                                <div class="field"><label for="l-{{ $name }}">{{ $label }}</label><input id="l-{{ $name }}" name="{{ $name }}" type="text" value="{{ request($name) }}" placeholder="{{ __('e.g. :example', ['example' => $example]) }}"></div>
                            @endforeach
                        </div>
                        <div style="display:flex;gap:10px;margin-top:16px;flex-wrap:wrap">
                            <button type="submit" class="btn btn-primary" style="border:0;cursor:pointer;font-family:inherit">{{ __('Search') }} <x-site.icon name="arrow" /></button>
                            <a href="{{ $url }}?mode=adv" class="btn btn-ghost">{{ __('Clear the fields') }}</a>
                        </div>
                    </form>
                @else
                    <form class="lib-form" method="get" action="{{ $url }}" role="search" data-live-search>
                        @foreach ($hidden(['q']) as $name => $value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach
                        <div class="lib-quick">
                            <label class="fsearch lib-q"><span class="sr">{{ __('Keywords') }}</span><x-site.icon name="search" size="18" />
                                <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Keywords, e.g. :example', ['example' => 'أدب الأطفال']) }}" autocomplete="off"></label>
                            <button type="submit" class="btn btn-primary lib-go" style="border:0;cursor:pointer;font-family:inherit">{{ __('Search') }}</button>
                        </div>
                    </form>
                    <div class="lib-topics"><span>{{ __('Suggested topics:') }}</span>
                        <div class="chips">
                            @foreach ($topics as $topic)
                                <a href="{{ $url }}?q={{ urlencode($topic) }}" @class(['fchip', 'on' => request('q') === $topic])>{{ $topic }}</a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <div data-live-part="results">
                <div class="lib-status" role="status" aria-live="polite">
                    @if ($results)
                        <p>{!! __('Search term ( :term ) — results ( :count )', ['term' => '<b>'.e($fields->implode('، ') ?: $filterText).'</b>', 'count' => '<b>'.$results->total().'</b>']) !!}</p>
                        @if ($filterText && $fields->isNotEmpty())
                            <p style="margin-top:6px">{{ __('Filtered by: :filters', ['filters' => $filterText]) }} · <a href="{{ $url }}?{{ http_build_query(array_filter(request()->only(['mode', 'q', 'subject', 'author', 'title', 'publisher']))) }}">{{ __('Remove filters') }}</a></p>
                        @endif
                    @else
                        <p>{!! __('The catalogue holds :count items from the Society\'s publications, projects, news and events. Start a search to see the results.', ['count' => '<b>'.$total.'</b>']) !!}</p>
                    @endif
                </div>
                @if ($results && $results->isNotEmpty())
                    <ol class="lib-results">
                        @foreach ($results as $item)
                            <li class="card lib-item">
                                <span class="li-ic"><x-site.icon name="book" size="20" /></span>
                                <div>
                                    <h3><a href="{{ $item['url'] }}">{!! $mark($item['title']) !!}</a></h3>
                                    <div class="li-meta">
                                        @if ($item['subject'])<span><b>{{ __('Subject') }}:</b> {!! $mark($item['subject']) !!}</span>@endif
                                        @if ($item['author'])<span><b>{{ __('Author') }}:</b> {!! $mark($item['author']) !!}</span>@endif
                                        <span><b>{{ __('Publisher') }}:</b> {{ $publisher }}</span>
                                        @if ($item['year'])<span><b>{{ __('Year') }}:</b> {{ $item['year'] }}</span>@endif
                                    </div>
                                </div>
                                <span class="li-kind">{{ $item['kind'] }}</span>
                            </li>
                        @endforeach
                    </ol>
                    {{ $results->onEachSide(1)->links('components.site.pagination') }}
                @elseif ($results)
                    <div class="empty show">
                        <strong>{{ __('No matching results') }}</strong>
                        <p>{{ __('Try a shorter word or a synonym, or use the advanced search.') }}</p>
                    </div>
                @endif
            </div>
        </div>
    </section>
</x-layouts.site>
