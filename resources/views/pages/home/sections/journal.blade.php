{{-- Journal of Arab Children block. $data: body, tags, button_label, url, image (admin → Homepage → Journal block). --}}
<section style="padding:0 0 96px">
    <div class="wrap">
        <div class="journal rv">
            <div class="blob" style="width:360px;height:360px;top:-140px;left:-120px;background:#E1F0FA" aria-hidden="true"></div>
            @if ($data['image'])
                <div class="jbook" style="position:relative;display:flex;align-items:center;justify-content:center">
                    <img src="{{ $data['image'] }}" alt="{{ __('Journal of Arab Children cover') }}" style="width:100%;max-width:320px;height:auto;display:block;filter:drop-shadow(0 30px 40px rgba(15,42,74,.28))" loading="lazy" decoding="async">
                </div>
            @endif
            <div style="position:relative">
                @if ($kicker)
                    <span class="eyebrow">{{ $kicker }}</span>
                @endif
                <h2 class="h2">{{ $title }}</h2>
                @if ($data['body'])
                    <p class="lead" style="max-width:640px">{{ $data['body'] }}</p>
                @endif
                @if ($data['tags'])
                    <div class="tags">
                        @foreach ($data['tags'] as $tag)
                            <span>{{ $tag }}</span>
                        @endforeach
                    </div>
                @endif
                @if ($subtitle)
                    <p style="font-size:14px;color:#4A6178;margin-top:18px">{{ $subtitle }}</p>
                @endif
                @if ($data['url'] && $data['button_label'])
                    <a href="{{ $data['url'] }}" class="btn btn-primary" style="margin-top:32px">{{ $data['button_label'] }} <x-site.icon name="arrow" /></a>
                @endif
            </div>
        </div>
    </div>
</section>
