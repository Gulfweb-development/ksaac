{{-- Kids story card. $index picks a design colour when the story has no cover colour. --}}
@props(['story', 'index' => 0])
@php($palette = ['#FFE6B8', '#D8EEFA', '#E3F3E6'])
<a href="{{ localized_url('kids/'.$story->slug) }}" class="story" style="color:inherit">
    <div class="story-ph" style="background:{{ $story->cover_color ?: $palette[$index % count($palette)] }};position:relative;overflow:hidden">
        @if ($cover = media_url($story->getFirstMedia('cover')))
            <img class="fill-img" src="{{ $cover }}" alt="" loading="lazy" decoding="async">
        @endif
    </div>
    <div style="padding:16px 18px 18px">
        <div style="font-size:16px;font-weight:600;line-height:1.5">{{ $story->title }}</div>
        <div style="font-size:13px;color:#6B5B45;margin-top:4px">{{ __('Illustrated story (Arabic)') }}</div>
    </div>
</a>
