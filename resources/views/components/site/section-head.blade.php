{{-- Section heading: eyebrow, title, optional lead, optional "view all" button. --}}
@props(['eyebrow', 'title', 'lead' => null, 'link' => null, 'linkLabel' => null])
<div {{ $attributes->class('sec-head rv') }}>
    <div>
        <span class="eyebrow">{{ $eyebrow }}</span>
        <h2 class="h2">{{ $title }}</h2>
        @if ($lead)
            <p class="lead">{{ $lead }}</p>
        @endif
    </div>
    @if ($link)
        <a href="{{ $link }}" class="btn btn-ghost">{{ $linkLabel }}</a>
    @endif
</div>
