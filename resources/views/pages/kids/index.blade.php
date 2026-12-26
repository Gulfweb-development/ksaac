{{-- Kids corner: illustrated stories (admin → Kids Stories, in admin order) and the Google Play app card (KSAAC site settings). Card text = story description (e.g. author and illustrator). --}}
@php($palette = ['#FFE6B8', '#D8EEFA', '#E3F3E6'])
<x-layouts.site :title="__('Kids Corner')" :description="__('Illustrated Arabic stories from the Society\'s publications, read page by page with the family.')">
    <section class="page-hero kids-hero">
        <div class="blob" style="width:360px;height:360px;top:-180px;left:-100px;background:#FFE9BD" aria-hidden="true"></div>
        <div class="blob" style="width:140px;height:140px;bottom:-40px;left:30%;background:#DDEFFA" aria-hidden="true"></div>
        <div class="blob" style="width:70px;height:70px;top:40px;left:42%;background:#E3F3E6" aria-hidden="true"></div>
        <div class="wrap kids-hero-in">
            <div>
                <nav aria-label="{{ __('Breadcrumb') }}">
                    <ol class="crumbs"><li><a href="{{ localized_url() }}">{{ __('Home') }}</a></li><li><span aria-current="page">{{ __('Kids Corner') }}</span></li></ol>
                </nav>
                <h1 class="page-title">{{ __('Kids Corner') }}</h1>
                <p class="page-sub">{{ __('Illustrated Arabic stories from the Society\'s publications, read page by page with the family.') }}</p>
            </div>
            @if ($appUrl)
                <a href="{{ $appUrl }}" class="app-card" target="_blank" rel="noopener">
                    <span class="app-ic"><x-site.icon name="store" size="26" /></span>
                    <span><small>{{ __('Get the Society app') }}</small><b dir="ltr">Google Play</b></span>
                </a>
            @endif
        </div>
    </section>

    <section class="sec sec-tight kids-sec">
        <div class="wrap">
            <div class="sec-head rv" style="margin-bottom:28px">
                <div><span class="eyebrow" style="color:#8A5300">{{ __('Kids Stories') }}</span><h2 class="h2">{{ __('Illustrated stories for our children') }}</h2></div>
                @if ($series)
                    <a href="{{ localized_url('projects/'.$series->slug) }}" class="btn btn-ghost">{{ __('About the series') }}</a>
                @endif
            </div>

            @if ($stories->isNotEmpty())
                <div class="kgrid">
                    @foreach ($stories as $story)
                        @php($url = localized_url('kids/'.$story->slug))
                        @php($pages = $story->getMedia('pages')->count())
                        <article class="card kcard rv">
                            <a class="kcover" href="{{ $url }}" aria-label="{{ __('Read the story :title', ['title' => $story->title]) }}" style="background:{{ $story->cover_color ?: $palette[$loop->index % count($palette)] }}">
                                @if ($cover = media_url($story->getFirstMedia('cover')))
                                    <img src="{{ $cover }}" alt="" loading="lazy" decoding="async">
                                @endif
                                <span class="kplay" aria-hidden="true"><x-site.icon name="book" size="24" /></span>
                            </a>
                            <div class="kbody">
                                @if ($pages)
                                    <div class="kbadges"><span class="kb">{{ trans_choice(':count pages', $pages) }}</span></div>
                                @endif
                                <h3><a href="{{ $url }}" style="color:inherit">{{ $story->title }}</a></h3>
                                @if ($story->description)
                                    <p class="kcredits">{{ $story->description }}</p>
                                @endif
                                <a href="{{ $url }}" class="btn btn-primary kread">{{ __('Read this story') }} <x-site.icon name="arrow" /></a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="empty show" role="status"><strong>{{ __('No stories yet') }}</strong></div>
            @endif

            <div class="kids-note rv">
                <span class="ic"><x-site.icon name="heart" size="20" /></span>
                <p>{{ __("These stories come from the Society's «Monthly Children's Book» project, funded by Dr. Souad Al-Sabah, which produced twenty books and stories for children about the environment, identity, friendship and respect for others.") }}
                    @if ($series)<a href="{{ localized_url('projects/'.$series->slug) }}">{{ __('Learn about the project') }}</a>.@endif
                </p>
            </div>
        </div>
    </section>
</x-layouts.site>
