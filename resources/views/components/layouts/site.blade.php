{{-- Public site layout (ksaac.org). Usage: <x-layouts.site :title="__('News')"> … </x-layouts.site> --}}
@props(['title' => null, 'description' => null, 'model' => null])
<!doctype html>
<html lang="{{ $lang }}" dir="{{ $direction }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#FFFFFF">
    <x-seo :model="$model" :title="$title" :description="$description" />
    <x-ga4 />
    <link rel="icon" href="{{ Vite::asset('resources/images/site/logo/ksaac-logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@300;400;500;600&display=swap" rel="stylesheet">
    @vite(["resources/css/site-{$lang}.css", 'resources/js/site.js'])
</head>
<body>
<div class="site motion" dir="{{ $direction }}">
    <a class="skip" href="#main">{{ __('Skip to content') }}</a>

    <x-site.util-bar />
    <x-site.header />

    <main id="main">
        {{ $slot }}
    </main>

    <x-site.footer />
</div>
</body>
</html>
