{{-- SEO head tags (App\View\Components\Seo). Usage notes: docs/seo.md --}}
@php
    $description = $seo->description();
    $image = $seo->image();
    $title = $seo->title();
@endphp
<title>{{ $title }}</title>
@if ($description)
    <meta name="description" content="{{ $description }}">
@endif
@if ($robots = $seo->robots())
    <meta name="robots" content="{{ $robots }}">
@endif
<link rel="canonical" href="{{ $seo->canonical() }}">
@foreach ($seo->alternates() as $hreflang => $href)
    <link rel="alternate" hreflang="{{ $hreflang }}" href="{{ $href }}">
@endforeach
@foreach ($seo->verification() as $name => $content)
    <meta name="{{ $name }}" content="{{ $content }}">
@endforeach

<meta property="og:site_name" content="{{ $seo->siteName() }}">
<meta property="og:type" content="{{ $seo->ogType() }}">
<meta property="og:title" content="{{ $title }}">
@if ($description)
    <meta property="og:description" content="{{ $description }}">
@endif
<meta property="og:url" content="{{ $seo->canonical() }}">
<meta property="og:locale" content="{{ $seo->locale === 'ar' ? 'ar_KW' : 'en_US' }}">
<meta name="twitter:card" content="{{ $image ? 'summary_large_image' : 'summary' }}">
@if ($image)
    <meta property="og:image" content="{{ $image }}">
    @if ($alt = $seo->imageAlt())
        <meta property="og:image:alt" content="{{ $alt }}">
    @endif
@endif

@foreach ($seo->citations() as [$name, $content])
    <meta name="{{ $name }}" content="{{ $content }}">
@endforeach

<script type="application/ld+json">{!! json_encode($seo->jsonLd(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
