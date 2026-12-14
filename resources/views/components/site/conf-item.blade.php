{{-- Conference list row. Optional $meta line under the title; $icon: building | school. --}}
@props(['url', 'title', 'meta' => null, 'icon' => 'building'])
<a href="{{ $url }}" class="card conf-item rv" style="color:inherit">
    <span class="conf-ico"><x-site.icon :name="$icon" size="24" /></span>
    @if ($meta)
        <span style="flex:1;display:flex;flex-direction:column">
            <span style="font-size:17px;font-weight:600;line-height:1.55">{{ $title }}</span>
            <span style="font-size:14px;color:#4A6178">{{ $meta }}</span>
        </span>
    @else
        <span style="flex:1;font-size:17px;font-weight:600;line-height:1.55">{{ $title }}</span>
    @endif
    <x-site.icon name="arrow" stroke="#1B5FAA" />
</a>
