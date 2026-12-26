{{-- Publication detail: cover + order / PDF buttons, facts, description, share; related books from the same category. --}}
@php
    $cover = media_url($publication->getFirstMedia('cover'));
    $pdf = $publication->getFirstMedia('file');
    $description = rich_text($publication->getTranslations('description'));
@endphp
<x-layouts.site :model="$publication">
    <x-site.page-hero :crumbs="[__('Society Publications') => localized_url('publications'), Str::limit($publication->title, 45) => null]" />

    <section class="sec sec-tight">
        <div class="wrap">
            <div class="pub-detail">
                <div class="pd-cover">
                    <div class="pd-frame" @if ($publication->cover_color) style="background:{{ $publication->cover_color }}" @endif>
                        @if ($cover)
                            <img src="{{ $cover }}" alt="{{ __('Cover of :title', ['title' => $publication->title]) }}" fetchpriority="high">
                        @endif
                    </div>
                    <a class="btn btn-primary pd-buy" href="{{ $publication->purchaseLink() }}">{{ __('Order') }} <x-site.icon name="arrow" /></a>
                    @if ($pdf)
                        <a class="btn btn-ghost pd-buy" href="{{ route('download', $pdf) }}" target="_blank" rel="noopener">{{ __('Download PDF') }}</a>
                    @endif
                    <a class="btn btn-ghost pd-buy" href="{{ localized_url('publications') }}">{{ __('All publications') }}</a>
                </div>

                <div class="pd-info">
                    @if ($publication->category)
                        <span class="chip">{{ $publication->category->name }}</span>
                    @endif
                    <h1 class="article-title" style="margin-top:12px !important">{{ $publication->title }}</h1>

                    <dl class="kvs">
                        @if ($publication->author)
                            <div class="kv"><dt>{{ __('Author') }}</dt><dd>{{ $publication->author }}</dd></div>
                        @endif
                        <div class="kv"><dt>{{ __('Publisher') }}</dt><dd>{{ localized_value(setting('ksaac.org_name')) }}</dd></div>
                        @if ($publication->category)
                            <div class="kv"><dt>{{ __('Category') }}</dt><dd>{{ $publication->category->name }}</dd></div>
                        @endif
                        @if ($publication->year)
                            <div class="kv"><dt>{{ __('Year published') }}</dt><dd>{{ $publication->year }}</dd></div>
                        @endif
                        @if ($price = $publication->priceLabel())
                            <div class="kv"><dt>{{ __('Price') }}</dt><dd>{{ $price }}</dd></div>
                        @endif
                    </dl>

                    @if ($description !== '')
                        <div class="prose">{!! $description !!}</div>
                    @else
                        <p class="muted-note">{{ __('No summary is available for this publication yet.') }}</p>
                    @endif

                    <x-site.share />
                </div>
            </div>

            @if ($related->isNotEmpty())
                <div class="pd-related">
                    <x-site.section-head :eyebrow="__('From the same category')" :title="__('Related publications')"
                        :link="localized_url('publications').'?category='.$publication->category->slug" :link-label="__('View all')" style="margin-bottom:22px" />
                    <div class="rbooks">
                        @foreach ($related as $item)
                            <a class="card rbook" href="{{ localized_url('publications/'.$item->slug) }}">
                                <span class="rcover" @if ($item->cover_color) style="background:{{ $item->cover_color }}" @endif>
                                    @if ($thumb = media_url($item->getFirstMedia('cover')))
                                        <img src="{{ $thumb }}" alt="" loading="lazy" decoding="async">
                                    @endif
                                </span>
                                <b>{{ $item->title }}</b>
                                @if ($item->author)
                                    <small>{{ $item->author }}</small>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>
</x-layouts.site>
