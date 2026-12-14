{{-- Kids story card. $story: url, title, image, alt, bg. --}}
@props(['story'])
<a href="{{ $story['url'] }}" class="story" style="color:inherit">
    <div class="story-ph" style="background:{{ $story['bg'] }};position:relative;overflow:hidden">
        <img class="fill-img" src="{{ $story['image'] }}" alt="{{ $story['alt'] }}" width="800" height="533" loading="lazy" decoding="async">
    </div>
    <div style="padding:16px 18px 18px">
        <div style="font-size:16px;font-weight:600;line-height:1.5">{{ $story['title'] }}</div>
        <div style="font-size:13px;color:#6B5B45;margin-top:4px">{{ __('Illustrated story (Arabic)') }}</div>
    </div>
</a>
