{{-- Conference detail: image, body (rich text), gallery, share; sidebar with facts, documents and other events. --}}
@php
    $image = media_url($conference->getFirstMedia('image'));
    $gallery = $conference->getMedia('gallery');
    $files = $conference->getMedia('files');
    $body = rich_text($conference->getTranslations('body'));
    $date = $conference->dateText(weekday: true);
@endphp
<x-layouts.site :model="$conference">
    <x-site.page-hero :crumbs="[__('Conferences & Events') => localized_url('events'), Str::limit($conference->title, 45) => null]">
        <h1 class="article-title">{{ $conference->title }}</h1>
        @if ($date || $conference->venue)
            <div class="article-meta">
                @if ($date)
                    <span><x-site.icon name="calendar" size="15" />{{ $date }}</span>
                @endif
                @if ($conference->venue)
                    <span><x-site.icon name="pin" size="15" />{{ $conference->venue }}</span>
                @endif
            </div>
        @endif
    </x-site.page-hero>

    <section class="sec sec-tight">
        <div class="wrap article-grid">
            <article>
                @if ($image)
                    <figure class="figure">
                        <span class="bg" style="background-image:url('{{ $image }}')" aria-hidden="true"></span>
                        <img src="{{ $image }}" alt="{{ $conference->title }}" fetchpriority="high">
                    </figure>
                @endif

                @if ($body !== '')
                    <div class="prose">{!! $body !!}</div>
                @elseif ($conference->summary)
                    <div class="prose"><p>{{ $conference->summary }}</p></div>
                @endif

                @if ($gallery->isNotEmpty())
                    <div class="ngallery">
                        @foreach ($gallery as $media)
                            <a href="{{ $media->getUrl() }}" target="_blank" rel="noopener"><img src="{{ media_url($media) }}" alt="" loading="lazy" decoding="async"></a>
                        @endforeach
                    </div>
                @endif

                <x-site.share />
            </article>

            <aside class="side">
                <div class="card side-card">
                    <h3>{{ __('Event details') }}</h3>
                    <ul class="facts">
                        @if ($date)
                            <li><span class="ic"><x-site.icon name="calendar" size="20" /></span><span><small>{{ __('Date') }}</small>{{ $date }}</span></li>
                        @endif
                        @if ($conference->venue)
                            <li><span class="ic"><x-site.icon name="building" size="20" /></span><span><small>{{ __('Venue') }}</small>{{ $conference->venue }}</span></li>
                        @endif
                        <li><span class="ic"><x-site.icon name="users" size="20" /></span><span><small>{{ __('Organizer') }}</small>{{ localized_value(setting('ksaac.org_name')) }}</span></li>
                    </ul>
                </div>

                @if ($files->isNotEmpty())
                    <div class="card side-card">
                        <h3>{{ __('Documents') }}</h3>
                        <ul class="facts">
                            @foreach ($files as $file)
                                <li><span class="ic"><x-site.icon name="link" size="20" /></span><a href="{{ route('download', $file) }}" target="_blank" rel="noopener">{{ $file->name }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($others->isNotEmpty())
                    <div class="card side-card">
                        <h3>{{ __('Other events') }}</h3>
                        <ul class="side-list">
                            @foreach ($others as $item)
                                <li>
                                    <a href="{{ localized_url('events/'.$item->slug) }}">
                                        @if ($thumb = media_url($item->getFirstMedia('image')))
                                            <span class="th"><img src="{{ $thumb }}" alt="" loading="lazy"></span>
                                        @else
                                            <span class="th icon"><x-site.icon name="building" /></span>
                                        @endif
                                        <span><b>{{ $item->title }}</b>@if ($meta = collect([$item->venue, $item->dateText()])->filter()->join(' · '))<small>{{ $meta }}</small>@endif</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                        <a href="{{ localized_url('events') }}" class="more" style="margin-top:18px">{{ __('All events') }} <x-site.icon name="arrow" size="16" /></a>
                    </div>
                @endif
            </aside>
        </div>
    </section>
</x-layouts.site>
