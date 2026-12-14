{{-- Kids corner. $data: stories (KidsStory collection), app_url (Google Play, admin → KSAAC site). --}}
<section style="padding:0 0 96px">
    <div class="wrap">
        <div class="kids rv">
            <div class="blob" style="width:200px;height:200px;top:-70px;right:-60px;background:#FFE9BD" aria-hidden="true"></div>
            <div class="blob" style="width:90px;height:90px;bottom:30px;right:38%;background:#DDEFFA" aria-hidden="true"></div>
            <div style="position:relative">
                @if ($kicker)
                    <span class="eyebrow" style="color:#8A5300">{{ $kicker }}</span>
                @endif
                <h2 class="h2">{{ $title }}</h2>
                @if ($subtitle)
                    <p class="lead" style="color:#5E5141">{{ $subtitle }}</p>
                @endif
                <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center">
                    <a href="{{ localized_url('kids') }}" class="btn btn-primary" style="margin-top:24px">{{ __('Visit Kids Corner') }}</a>
                    @if ($data['app_url'])
                        <a href="{{ $data['app_url'] }}" class="play" aria-label="GET IT ON Google Play">
                            <x-site.icon name="store" size="22" />
                            <span style="display:flex;flex-direction:column;line-height:1.2;direction:ltr;text-align:left"><span style="font-size:10px;letter-spacing:.5px">GET IT ON</span> <span style="font-size:16px;font-weight:600">Google Play</span></span>
                        </a>
                    @endif
                </div>
            </div>
            <div class="stories" style="position:relative">
                @foreach ($data['stories'] as $story)
                    <x-site.story-card :story="$story" :index="$loop->index" />
                @endforeach
            </div>
            <div class="story-dots" aria-hidden="true">
                @foreach ($data['stories'] as $story)
                    <span @class(['on' => $loop->first])></span>
                @endforeach
            </div>
        </div>
    </div>
</section>
