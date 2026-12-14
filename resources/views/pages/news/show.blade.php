{{-- News detail: article + share/print, newer/older pager, sidebar with other news and the newsletter link. --}}
@php
    $image = media_url($news->getFirstMedia('image'));
    $gallery = $news->getMedia('gallery');
    // Rich-editor HTML from admin, sanitised by Filament's renderer. An emptied editor saves "<p></p>": count it as empty so the other language shows.
    $body = localized_value(array_map(fn ($html) => filled(strip_tags((string) $html, '<img>')) ? $html : '', $news->getTranslations('body')));
    $body = $body !== '' ? \Filament\Forms\Components\RichEditor\RichContentRenderer::make($body)->fileAttachmentsDisk('public')->toHtml() : '';
@endphp
<x-layouts.site :model="$news">
    <x-site.page-hero :crumbs="[__('News') => localized_url('news'), Str::limit($news->title, 45) => null]">
        <h1 class="article-title">{{ $news->title }}</h1>
        <x-site.news-meta :news="$news" class="article-meta" />
    </x-site.page-hero>

    <section class="sec sec-tight">
        <div class="wrap article-grid">
            <article>
                @if ($image)
                    <figure class="figure">
                        <span class="bg" style="background-image:url('{{ $image }}')" aria-hidden="true"></span>
                        <img src="{{ $image }}" alt="{{ $news->title }}" fetchpriority="high">
                    </figure>
                @endif

                <div class="prose">{!! $body !!}</div>

                @if ($gallery->isNotEmpty())
                    <div class="ngallery">
                        @foreach ($gallery as $media)
                            <a href="{{ $media->getUrl() }}" target="_blank" rel="noopener"><img src="{{ media_url($media) }}" alt="" loading="lazy" decoding="async"></a>
                        @endforeach
                    </div>
                @endif

                <div class="share">
                    <b><x-site.icon name="share" /> {{ __('Share:') }}</b>
                    <a href="#" data-share="x" aria-label="{{ __('Share on X') }}">X</a>
                    <a href="#" data-share="facebook" aria-label="{{ __('Share on Facebook') }}">f</a>
                    <a href="#" data-share="whatsapp" aria-label="{{ __('Share on WhatsApp') }}">W</a>
                    <a href="#" data-share="linkedin" aria-label="{{ __('Share on LinkedIn') }}">in</a>
                    <button type="button" data-share="copy" aria-label="{{ __('Copy page link') }}"><x-site.icon name="link" /></button>
                    <span class="copied" role="status" hidden>{{ __('Link copied') }}</span>
                    <button type="button" class="print-btn" data-print aria-label="{{ __('Print page') }}"><x-site.icon name="print" /> {{ __('Print') }}</button>
                </div>

                @if ($newer || $older)
                    <nav class="pager" aria-label="{{ __('News navigation') }}">
                        @if ($newer)
                            <a class="card" href="{{ localized_url('news/'.$newer->slug) }}"><small>{{ __('Newer story') }}</small><b>{{ $newer->title }}</b></a>
                        @else
                            <span></span>
                        @endif
                        @if ($older)
                            <a class="card" href="{{ localized_url('news/'.$older->slug) }}"><small>{{ __('Older story') }}</small><b>{{ $older->title }}</b></a>
                        @endif
                    </nav>
                @endif
            </article>

            <aside class="side">
                @if ($others->isNotEmpty())
                    <div class="card side-card">
                        <h3>{{ __('More news') }}</h3>
                        <ul class="side-list">
                            @foreach ($others as $item)
                                <li>
                                    <a href="{{ localized_url('news/'.$item->slug) }}">
                                        <span class="th">@if ($thumb = media_url($item->getFirstMedia('image')))<img src="{{ $thumb }}" alt="" loading="lazy">@endif</span>
                                        <span><b>{{ $item->title }}</b>@if ($item->published_at)<small>{{ $item->published_at->translatedFormat('j F Y') }}</small>@endif</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                        <a href="{{ localized_url('news') }}" class="more" style="margin-top:18px">{{ __('All news') }} <x-site.icon name="arrow" size="16" /></a>
                    </div>
                @endif
                <div class="card side-card" style="background:#F4F9FD">
                    <h3>{{ __('Newsletter') }}</h3>
                    <p style="font-size:14px;color:#4A6178">{{ __('Sign up to receive the Society\'s new publications and news by email.') }}</p>
                    <a href="{{ localized_url().'#newsletter' }}" class="btn btn-primary" style="margin-top:14px;width:100%;justify-content:center">{{ __('Subscribe') }}</a>
                </div>
            </aside>
        </div>
    </section>
</x-layouts.site>
