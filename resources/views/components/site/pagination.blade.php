{{-- Site pagination: {{ $items->links('components.site.pagination') }}. Pills reuse the filter-chip style (.fchip). --}}
@if ($paginator->hasPages())
    <nav class="pagi" aria-label="{{ __('Page navigation') }}">
        @if ($paginator->onFirstPage())
            <span class="fchip" aria-disabled="true"><x-site.icon name="prev" size="16" /><span class="sr">{{ __('Previous') }}</span></span>
        @else
            <a class="fchip" href="{{ $paginator->previousPageUrl() }}" rel="prev"><x-site.icon name="prev" size="16" /><span class="sr">{{ __('Previous') }}</span></a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="fchip" aria-disabled="true">{{ $element }}</span>
            @else
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="fchip on" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="fchip" href="{{ $url }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a class="fchip" href="{{ $paginator->nextPageUrl() }}" rel="next"><x-site.icon name="next" size="16" /><span class="sr">{{ __('Next') }}</span></a>
        @else
            <span class="fchip" aria-disabled="true"><x-site.icon name="next" size="16" /><span class="sr">{{ __('Next') }}</span></span>
        @endif
    </nav>
@endif
