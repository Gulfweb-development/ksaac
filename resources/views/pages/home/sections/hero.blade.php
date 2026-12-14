{{-- Hero slideshow (js/site/main.js). $data: HeroSlide collection. --}}
<section class="hs" aria-roledescription="carousel" aria-label="{{ __('Society highlights') }}">
    <div class="slides" style="transform: translateX(0%)">
        @foreach ($data as $slide)
            @php($video = $slide->getFirstMedia('video'))
            <figure @class(['slide', 'on' => $loop->first]) aria-hidden="{{ $loop->first ? 'false' : 'true' }}" @unless ($loop->first) inert @endunless>
                @if ($video)
                    <video src="{{ $video->getUrl() }}" poster="{{ media_url($slide->getFirstMedia('image')) }}" autoplay muted loop playsinline style="width:100%;height:100%;object-fit:cover;object-position:{{ $slide->image_position ?: 'center' }}"></video>
                @else
                    <img src="{{ media_url($slide->getFirstMedia('image')) }}" alt="" style="object-position: {{ $slide->image_position ?: 'center' }}"
                        @if ($loop->first) fetchpriority="high" @else loading="lazy" decoding="async" @endif>
                @endif
                <div class="shade" aria-hidden="true"></div>
                <div class="wrap stxt-wrap">
                    <div class="stxt">
                        @if ($slide->kicker)
                            <span class="chip">{{ $slide->kicker }}</span>
                        @endif
                        <{{ $loop->first ? 'h1' : 'h2' }} class="h1">{{ $slide->title }}@if ($slide->highlight)<br><span>{{ $slide->highlight }}</span>@endif</{{ $loop->first ? 'h1' : 'h2' }}>
                        @if ($slide->subtitle)
                            <p class="slead">{{ $slide->subtitle }}</p>
                        @endif
                        @if ($slide->button_label || $slide->secondary_button_label)
                            <div class="sbtns">
                                @if ($slide->button_label && $slide->button_url)
                                    <a href="{{ site_link($slide->button_url) }}" class="btn btn-primary">{{ $slide->button_label }} <x-site.icon name="arrow" /></a>
                                @endif
                                @if ($slide->secondary_button_label && $slide->secondary_button_url)
                                    <a href="{{ site_link($slide->secondary_button_url) }}" class="btn btn-ghost">{{ $slide->secondary_button_label }}</a>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </figure>
        @endforeach
    </div>
    @if ($data->count() > 1)
        <div class="wrap hs-ui-wrap">
            <div class="slider-ui">
                <button type="button" class="sbtn" aria-label="{{ __('Previous slide') }}" data-action="prev"><x-site.icon name="prev" /></button>
                <button type="button" class="sbtn" aria-label="{{ __('Pause slideshow') }}" data-action="pause">
                    <span class="ic-play" hidden><x-site.icon name="play" size="16" /></span>
                    <span class="ic-pause"><x-site.icon name="pause" size="16" /></span>
                </button>
                <button type="button" class="sbtn" aria-label="{{ __('Next slide') }}" data-action="next"><x-site.icon name="next" /></button>
                <span class="dots">
                    @foreach ($data as $slide)
                        <button type="button" @class(['dot', 'on' => $loop->first]) aria-label="{{ __('Slide :n', ['n' => $loop->iteration]) }}" data-action="go" data-i="{{ $loop->index }}"></button>
                    @endforeach
                </span>
                <span class="sctr">01 / {{ str_pad($data->count(), 2, '0', STR_PAD_LEFT) }}</span>
            </div>
        </div>
    @endif
</section>
