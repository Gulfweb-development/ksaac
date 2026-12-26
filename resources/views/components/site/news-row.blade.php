{{-- Compact news card (home news list). --}}
@props(['news'])
<article class="card news-row rv">
    <div style="display:flex;flex-direction:column;gap:8px;padding:6px 4px">
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
            @if ($news->published_at)
                <span class="ndate"><x-site.icon name="calendar" size="14" /> {{ $news->published_at->translatedFormat('j F Y') }}</span>
            @endif
            @if ($news->location)
                <span style="font-size:13px;font-weight:500;color:#1B5FAA">{{ $news->location }}</span>
            @endif
        </div>
        <h3 class="news-row-t">{{ $news->title }}</h3>
        <a href="{{ localized_url('news/'.$news->slug) }}" class="more" style="margin-top:auto">{{ __('Read more') }}
            <x-site.icon name="arrow" size="16" />
        </a>
    </div>
    <div class="thumb ph">
        @if ($image = media_url($news->getFirstMedia('image')))
            <img class="fill-img" src="{{ $image }}" alt="" loading="lazy" decoding="async">
        @endif
    </div>
</article>
