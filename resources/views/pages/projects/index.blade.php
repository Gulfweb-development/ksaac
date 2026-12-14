{{-- Society projects list: search + sort (server-side, kept across pages; typing updates results live via data-live-search in js/site/pages.js), paginated. Card text = summary, else the start of the body. --}}
<x-layouts.site :title="__('Society Projects')" :description="__('Studies, research, scales and publications the Society has carried out for Arab childhood since the 1980s.')">
    <x-site.page-hero :crumbs="[__('Society Projects') => null]" ring>
        <h1 class="page-title">{{ __('Society Projects') }}</h1>
        <p class="page-sub">{{ __('Studies, research, scales and publications the Society has carried out for Arab childhood since the 1980s.') }}</p>
    </x-site.page-hero>
    <h2 class="sr-only">{{ __('Projects list') }}</h2>

    <section class="sec sec-tight">
        <div class="wrap">
            <form class="ptoolbar" method="get" action="{{ localized_url('projects') }}" role="search" data-live-search>
                <label class="fsearch">
                    <span class="sr">{{ __('Search the projects') }}</span>
                    <x-site.icon name="search" />
                    <input type="search" name="q" value="{{ $search }}" autocomplete="off" maxlength="100" placeholder="{{ __('Search the projects…') }}">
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
                    <p class="result-line" role="status">{{ __('Showing :count projects', ['count' => $projects->total()]) }}</p>
                    @if ($search !== '')
                        <a class="clear-filters" href="{{ localized_url('projects') }}">{{ __('Clear search') }}</a>
                    @endif
                </div>

                @if ($projects->isNotEmpty())
                    <div class="pgrid">
                        @foreach ($projects as $project)
                            @php($url = localized_url('projects/'.$project->slug))
                            @php($text = $project->summary ?: Str::limit(trim(html_entity_decode(strip_tags((string) $project->body))), 150))
                            <article class="card pcard rv">
                                <a href="{{ $url }}" tabindex="-1" aria-hidden="true">
                                    @if ($image = media_url($project->getFirstMedia('image')))
                                        <span class="pimg"><img src="{{ $image }}" alt="" loading="lazy" decoding="async"></span>
                                    @else
                                        <span class="pimg icon"><x-site.icon name="target" /></span>
                                    @endif
                                </a>
                                <div class="pbody">
                                    <h3><a href="{{ $url }}" style="color:inherit">{{ $project->title }}</a></h3>
                                    @if ($text)
                                        <p>{{ $text }}</p>
                                    @endif
                                    <a href="{{ $url }}" class="more" style="margin-top:auto">{{ __('Project details') }} <x-site.icon name="arrow" size="16" /></a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="empty show" role="status">
                        @if ($search !== '')
                            <strong>{{ __('No matching projects') }}</strong>
                            <p>{{ __('Try another search word.') }}</p>
                            <a href="{{ localized_url('projects') }}" class="btn btn-ghost" style="margin-top:10px">{{ __('Show all projects') }}</a>
                        @else
                            <strong>{{ __('No projects yet') }}</strong>
                        @endif
                    </div>
                @endif
                {{ $projects->onEachSide(1)->links('components.site.pagination') }}
            </div>
        </div>
    </section>
</x-layouts.site>
