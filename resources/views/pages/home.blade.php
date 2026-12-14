{{-- Home: sections in the order and visibility saved in admin → Homepage. One partial per key in pages/home/sections. --}}
<x-layouts.site>
    @foreach ($sections as $section)
        @include('pages.home.sections.'.$section['key'], $section)
    @endforeach
</x-layouts.site>
