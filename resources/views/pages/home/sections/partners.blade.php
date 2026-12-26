{{-- Partners marquee. $data: Partner collection; a partner with a URL links out. --}}
<section style="padding:0 0 56px">
    <div class="wrap">
        <div class="sec-head rv" style="justify-content:center;text-align:center">
            <div style="display:flex;flex-direction:column;align-items:center">
                @if ($kicker)
                    <span class="eyebrow">{{ $kicker }}</span>
                @endif
                <h2 class="h2">{{ $title }}</h2>
                @if ($subtitle)
                    <p class="lead">{{ $subtitle }}</p>
                @endif
            </div>
        </div>
    </div>
    <x-site.marquee :label="$title" fast>
        @foreach ($data as $partner)
            @php($logo = $partner->getFirstMediaUrl('logo'))
            <a @if ($partner->url) href="{{ $partner->url }}" rel="noopener" @endif class="partner" title="{{ $partner->name }}">
                @if ($logo)
                    <img src="{{ $logo }}" alt="{{ $partner->name }}" style="height:64px;width:auto;max-width:200px;object-fit:contain;display:block" loading="lazy" decoding="async">
                @else
                    {{ $partner->name }}
                @endif
            </a>
        @endforeach
    </x-site.marquee>
</section>
