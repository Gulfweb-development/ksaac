{{-- About block. $data: body, quote, quote_by, button_label, button_url, image (admin → Homepage → About block). --}}
<section class="sec" style="padding-bottom:64px">
    <div class="wrap about-grid">
        @if ($data['image'])
            <div class="about-img ph rv"><img class="fill-img" src="{{ $data['image'] }}" alt="" loading="lazy" decoding="async"></div>
        @endif
        <div class="rv">
            @if ($kicker)
                <span class="eyebrow">{{ $kicker }}</span>
            @endif
            <h2 class="h2">{{ $title }}</h2>
            @if ($data['body'])
                <p class="lead">{{ $data['body'] }}</p>
            @endif
            @if ($data['quote'])
                <div class="mission">
                    <span class="mono" style="flex:none;background:#fff"><x-site.icon name="target" size="20" /></span>
                    <div>
                        @if ($data['quote_by'])
                            <div style="font-weight:600;font-size:16px">{{ $data['quote_by'] }}</div>
                        @endif
                        <p style="color:#33506D;font-size:16px;margin-top:4px">{{ $data['quote'] }}</p>
                    </div>
                </div>
            @endif
            @if ($data['button_label'] && $data['button_url'])
                <a href="{{ $data['button_url'] }}" class="btn btn-primary" style="margin-top:28px">{{ $data['button_label'] }} <x-site.icon name="arrow" /></a>
            @endif
        </div>
    </div>
</section>
