{{-- Inner-page header: breadcrumbs, then the page title (slot). $crumbs: label => url; the last one is the current page (url null). Home is added first. ring: the dashed circle list pages have. --}}
@props(['crumbs' => [], 'ring' => false])
<section class="page-hero">
    <div class="blob" style="width:420px;height:420px;top:-220px;left:-120px;background:#E3F1FA" aria-hidden="true"></div>
    @if ($ring)
        <div class="blob ring" style="width:220px;height:220px;bottom:-120px;left:22%;border:2px dashed #CFE6F5" aria-hidden="true"></div>
    @endif
    <div class="wrap">
        <nav aria-label="{{ __('Breadcrumb') }}">
            <ol class="crumbs">
                @foreach ([__('Home') => localized_url(), ...$crumbs] as $label => $url)
                    <li>@if ($url)<a href="{{ $url }}">{{ $label }}</a>@else<span aria-current="page">{{ $label }}</span>@endif</li>
                @endforeach
            </ol>
        </nav>
        {{ $slot }}
    </div>
</section>
