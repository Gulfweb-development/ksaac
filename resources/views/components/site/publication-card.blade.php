{{-- Publication card on the publications list (cover, category, title, author, year, details/order buttons). --}}
@props(['publication'])
@php
    $url = localized_url('publications/'.$publication->slug);
    $cover = media_url($publication->getFirstMedia('cover'));
@endphp
<article class="card bcard rv">
    <a class="bcover" href="{{ $url }}" aria-label="{{ __('Details of :title', ['title' => $publication->title]) }}" @if ($publication->cover_color) style="background:{{ $publication->cover_color }}" @endif>
        @if ($cover)
            <img src="{{ $cover }}" alt="{{ __('Cover of :title', ['title' => $publication->title]) }}" loading="lazy" decoding="async">
        @endif
    </a>
    <div class="bbody">
        @if ($publication->category)
            <span class="bcat">{{ $publication->category->name }}</span>
        @endif
        <h3><a href="{{ $url }}" style="color:inherit">{{ $publication->title }}</a></h3>
        @if ($publication->author)
            <span class="bauth">{{ $publication->author }}</span>
        @endif
        @if ($publication->year)
            <div class="bmeta"><span><x-site.icon name="calendar" size="15" />{{ $publication->year }}</span></div>
        @endif
        <div class="bact">
            <a class="btn btn-ghost" href="{{ $url }}">{{ __('Details') }}</a>
            <a class="btn btn-primary" href="{{ $publication->purchaseLink() }}">{{ __('Order') }}</a>
        </div>
    </div>
</article>
