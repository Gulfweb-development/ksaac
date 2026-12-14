{{-- Publication cover card. $index picks a design colour when the publication has no cover colour. --}}
@props(['publication', 'index' => 0])
@php($palette = ['#1B5FAA', '#E8F3FB', '#0F2A4A', '#FCE7BF', '#1C78B8', '#DCEFF9', '#16466F', '#F4F9FD'])
<a href="{{ localized_url('publications/'.$publication->slug) }}" class="book" style="color:inherit">
    <div class="cover" style="background:{{ $publication->cover_color ?: $palette[$index % count($palette)] }};padding:0">
        @if ($cover = media_url($publication->getFirstMedia('cover')))
            <img class="fill-img" src="{{ $cover }}" alt="" loading="lazy" decoding="async">
        @endif
    </div>
    <div class="book-t">{{ $publication->title }}</div>
    @if ($publication->author)
        <div class="book-a">{{ $publication->author }}</div>
    @endif
</a>
