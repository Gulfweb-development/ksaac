{{-- Compact news card (home news list). $news: url, title, date, place, image, alt, position, width, height. --}}
@props(['news'])
<article class="card news-row rv">
    <div style="display:flex;flex-direction:column;gap:8px;padding:6px 4px">
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
            <span class="ndate"><x-site.icon name="calendar" size="14" /> {{ $news['date'] }}</span>
            <span style="font-size:13px;font-weight:500;color:#1B5FAA">{{ $news['place'] }}</span>
        </div>
        <h3 class="news-row-t">{{ $news['title'] }}</h3>
        <a href="{{ $news['url'] }}" class="more" style="margin-top:auto">{{ __('Read more') }}
            <x-site.icon name="arrow" size="16" />
        </a>
    </div>
    <div class="thumb ph"><img class="fill-img" src="{{ $news['image'] }}" alt="{{ $news['alt'] }}" style="object-position: {{ $news['position'] }}" width="{{ $news['width'] }}" height="{{ $news['height'] }}" loading="lazy" decoding="async"></div>
</article>
