{{-- News date + place (each hidden when empty). Usage: <x-site.news-meta :news="$news" class="nmeta" /> --}}
@props(['news'])
@if ($news->published_at || $news->location)
    <div {{ $attributes }}>
        @if ($news->published_at)
            <span><x-site.icon name="calendar" size="15" />{{ $news->published_at->translatedFormat('j F Y') }}</span>
        @endif
        @if ($news->location)
            <span><x-site.icon name="pin" size="15" />{{ $news->location }}</span>
        @endif
    </div>
@endif
