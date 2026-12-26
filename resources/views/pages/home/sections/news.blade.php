{{-- Latest news: newest as a large card, the next ones as rows. $data: News collection. --}}
@php($lead = $data->first())
<section class="sec" style="background:#FFFFFF">
    <div class="wrap">
        <x-site.section-head :eyebrow="$kicker" :title="$title" :lead="$subtitle" :link="localized_url('news')" :link-label="__('All news')" />
        <div class="news-wrap">
            <article class="card news-big rv">
                <div class="news-big-body">
                    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
                        @if ($lead->location)
                            <span class="chip"><x-site.icon name="pin" size="13" stroke-width="2" /> {{ $lead->location }}</span>
                        @endif
                        @if ($lead->published_at)
                            <span class="ndate"><x-site.icon name="calendar" size="15" /> {{ $lead->published_at->translatedFormat('j F Y') }}</span>
                        @endif
                    </div>
                    <h3 class="news-big-t">{{ $lead->title }}</h3>
                    @if ($lead->excerpt)
                        <p class="news-big-x">{{ $lead->excerpt }}</p>
                    @endif
                    <span class="nline" aria-hidden="true"></span>
                    <a href="{{ localized_url('news/'.$lead->slug) }}" class="news-cta"><span class="news-cta-ic"><x-site.icon name="arrow" /></span>{{ __('Read the story') }}</a>
                </div>
                @if ($image = media_url($lead->getFirstMedia('image')))
                    <div class="news-big-img ph"><img class="fill-img" src="{{ $image }}" alt="" loading="lazy" decoding="async"></div>
                @endif
            </article>
            <div class="news-list">
                @foreach ($data->skip(1) as $item)
                    <x-site.news-row :news="$item" />
                @endforeach
            </div>
        </div>
    </div>
</section>
