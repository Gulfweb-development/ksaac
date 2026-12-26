{{-- News list card. featured: the wide first card on the news page; latest: show the "latest story" chip on it. --}}
@props(['news', 'featured' => false, 'latest' => false])
@php
    $url = localized_url('news/'.$news->slug);
    $image = media_url($news->getFirstMedia('image'));
@endphp
<article @class(['card rv', 'nfeature' => $featured, 'ncard' => ! $featured])>
    <a class="nimg ph" href="{{ $url }}" tabindex="-1" aria-hidden="true">
        @if ($image)
            <img src="{{ $image }}" alt="" @if ($featured) fetchpriority="high" @else loading="lazy" @endif decoding="async">
        @endif
    </a>
    <div class="nbody">
        @if ($featured)
            @if ($latest)
                <span class="chip" style="align-self:flex-start">{{ __('Latest story') }}</span>
            @endif
            <h2><a href="{{ $url }}" style="color:inherit">{{ $news->title }}</a></h2>
        @else
            <h3><a href="{{ $url }}" style="color:inherit">{{ $news->title }}</a></h3>
        @endif
        @if ($news->excerpt)
            <p>{{ $news->excerpt }}</p>
        @endif
        <x-site.news-meta :news="$news" class="nmeta" />
        @if ($featured)
            <a href="{{ $url }}" class="news-cta" style="margin-top:auto"><span class="news-cta-ic"><x-site.icon name="arrow" /></span>{{ __('Read the story') }}</a>
        @endif
    </div>
</article>
