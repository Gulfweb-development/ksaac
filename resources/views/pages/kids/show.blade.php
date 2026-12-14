{{-- Kids story reader: one illustrated page at a time (js/site/pages.js [data-reader]; strings come from data-* so they follow the page language), thumbnails, optional PDF, other stories. --}}
@php
    $pages = $story->getMedia('pages');
    $pdf = $story->getFirstMedia('file');
    $pageText = fn (int $page) => __('Page :page of :total', ['page' => $page, 'total' => $pages->count()]);
    $altText = fn (int $page) => __('Page :page of the story :title', ['page' => $page, 'title' => $story->title]);
@endphp
<x-layouts.site :model="$story">
    <section class="page-hero kids-hero" style="padding-bottom:30px">
        <div class="blob" style="width:300px;height:300px;top:-170px;left:-90px;background:#FFE9BD" aria-hidden="true"></div>
        <div class="wrap">
            <nav aria-label="{{ __('Breadcrumb') }}">
                <ol class="crumbs">
                    <li><a href="{{ localized_url() }}">{{ __('Home') }}</a></li>
                    <li><a href="{{ localized_url('kids') }}">{{ __('Kids Corner') }}</a></li>
                    <li><span aria-current="page">{{ Str::limit($story->title, 45) }}</span></li>
                </ol>
            </nav>
            <h1 class="article-title">{{ $story->title }}</h1>
            @if ($story->description)
                <p class="page-sub" style="font-size:16px">{{ $story->description }}</p>
            @endif
        </div>
    </section>

    <section class="sec sec-tight" style="padding-top:36px">
        <div class="wrap">
            @if ($pages->isNotEmpty())
                <div class="reader" data-reader aria-roledescription="{{ __('Story reader') }}" aria-label="{{ $story->title }}"
                     data-count="{{ __('Page :page of :total') }}" data-alt="{{ __('Page :page of the story :title') }}">
                    <div class="rstage">
                        <button type="button" class="rnav rprev" data-r="prev" aria-label="{{ __('Previous page') }}"><x-site.icon name="prev" size="26" stroke-width="2.2" /></button>
                        <figure class="rpage"><img src="{{ $pages->first()->getUrl() }}" alt="{{ $altText(1) }}" data-r-img fetchpriority="high"></figure>
                        <button type="button" class="rnav rnext" data-r="next" aria-label="{{ __('Next page') }}"><x-site.icon name="next" size="26" stroke-width="2.2" /></button>
                    </div>
                    <div class="rbar">
                        <span class="rcount" data-r-count>{{ $pageText(1) }}</span>
                        <div class="rprogress" aria-hidden="true"><span data-r-bar style="width:{{ round(100 / $pages->count(), 2) }}%"></span></div>
                        <button type="button" class="btn btn-ghost rfull" data-r="full"><x-site.icon name="expand" size="16" /> {{ __('Full screen') }}</button>
                        @if ($pdf)
                            <a class="btn btn-ghost" href="{{ route('download', $pdf) }}" target="_blank" rel="noopener">{{ __('Download PDF') }}</a>
                        @endif
                    </div>
                    <div class="rthumbs" role="group" aria-label="{{ __('Story pages') }}">
                        @foreach ($pages as $page)
                            <button type="button" @class(['rthumb', 'on' => $loop->first]) data-i="{{ $loop->index }}" aria-label="{{ __('Page :page', ['page' => $loop->iteration]) }}"><img src="{{ $page->getUrl() }}" alt="" loading="lazy"></button>
                        @endforeach
                    </div>
                </div>
            @elseif ($pdf)
                <a class="btn btn-primary" href="{{ route('download', $pdf) }}" target="_blank" rel="noopener">{{ __('Download PDF') }}</a>
            @endif

            @if ($others->isNotEmpty())
                <div class="sec-head" style="margin:48px 0 20px">
                    <div><span class="eyebrow" style="color:#8A5300">{{ __('Kids Corner') }}</span><h2 class="h2" style="font-size:26px">{{ __('More stories') }}</h2></div>
                    <a href="{{ localized_url('kids') }}" class="btn btn-ghost">{{ __('All stories') }}</a>
                </div>
                <div class="rothers">
                    @foreach ($others as $item)
                        <a class="card rother" href="{{ localized_url('kids/'.$item->slug) }}">
                            <span class="rocover" @if ($item->cover_color) style="background:{{ $item->cover_color }}" @endif>
                                @if ($cover = media_url($item->getFirstMedia('cover')))
                                    <img src="{{ $cover }}" alt="" loading="lazy">
                                @endif
                            </span>
                            <b>{{ $item->title }}</b>
                            @if ($count = $item->getMedia('pages')->count())
                                <small>{{ trans_choice(':count pages', $count) }}</small>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
</x-layouts.site>
