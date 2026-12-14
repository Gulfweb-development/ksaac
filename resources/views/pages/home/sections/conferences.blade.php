{{-- Conferences: most recent as a main card, the rest as a list. $data: Conference collection. --}}
@php
    $main = $data->first();
    $when = fn ($conference) => $conference->starts_on?->translatedFormat('j F Y');
@endphp
<section class="sec" style="padding-top:0">
    <div class="wrap">
        <x-site.section-head :eyebrow="$kicker" :title="$title" :lead="$subtitle" :link="localized_url('events')" :link-label="__('All conferences')" />
        <div class="conf-grid">
            <article class="card conf-main rv">
                @if ($image = media_url($main->getFirstMedia('image')))
                    <div class="ph"><img class="fill-img" src="{{ $image }}" alt="" loading="lazy" decoding="async"></div>
                @endif
                <div style="padding:28px 30px 30px">
                    <span class="chip">{{ __('Most recent') }}</span>
                    <h3 style="font-size:24px;font-weight:600;line-height:1.5;margin-top:14px">{{ $main->title }}</h3>
                    @if ($main->summary)
                        <p style="font-size:16px;color:#4A6178;margin-top:10px">{{ $main->summary }}</p>
                    @endif
                    <div style="display:flex;gap:20px;flex-wrap:wrap;margin-top:14px;font-size:15px;color:#4A6178">
                        @if ($main->starts_on)
                            <span style="display:inline-flex;align-items:center;gap:8px"><x-site.icon name="calendar" size="16" stroke="#1B5FAA" /> {{ $when($main) }}</span>
                        @endif
                        @if ($main->venue)
                            <span style="display:inline-flex;align-items:center;gap:8px"><x-site.icon name="pin" size="16" stroke="#1B5FAA" /> {{ $main->venue }}</span>
                        @endif
                    </div>
                    <a href="{{ localized_url('events/'.$main->slug) }}" class="more" style="margin-top:20px">{{ __('Details') }} <x-site.icon name="arrow" size="16" /></a>
                </div>
            </article>
            @if ($data->count() > 1)
                <div class="conf-list">
                    @foreach ($data->skip(1) as $conference)
                        <x-site.conf-item :url="localized_url('events/'.$conference->slug)" :title="$conference->title"
                            :meta="collect([$conference->venue, $when($conference)])->filter()->join(' · ') ?: null" />
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</section>
