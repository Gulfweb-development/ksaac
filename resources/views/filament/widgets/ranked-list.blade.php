<x-filament-widgets::widget>
    <x-filament::section :heading="$this->getHeading()">
        @if (empty($rows))
            <p style="padding:2rem 0;text-align:center;font-size:.875rem;opacity:.6">{{ __('No data for this period yet.') }}</p>
        @else
            <div style="display:flex;justify-content:space-between;font-size:.7rem;font-weight:600;letter-spacing:.04em;text-transform:uppercase;opacity:.55;padding-bottom:.5rem">
                <span>{{ __('Name') }}</span>
                <span>{{ $this->getColumnLabel() }}</span>
            </div>
            <ol style="display:flex;flex-direction:column;gap:.35rem;margin:0;padding:0;list-style:none">
                @foreach ($rows as $label => $count)
                    <li title="{{ $label }} — {{ number_format($count) }} ({{ round($count / $total * 100) }}%)"
                        style="position:relative;display:flex;align-items:center;justify-content:space-between;gap:.75rem;padding:.45rem .6rem;border-radius:.375rem;font-size:.85rem;overflow:hidden">
                        <span aria-hidden="true" style="position:absolute;inset-block:0;inset-inline-start:0;width:{{ max(2, round($count / $max * 100)) }}%;background:rgb(42 120 214 / .12);border-radius:.375rem"></span>
                        <span dir="ltr" style="position:relative;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $label }}</span>
                        <span style="position:relative;font-variant-numeric:tabular-nums;font-weight:600">{{ number_format($count) }}</span>
                    </li>
                @endforeach
            </ol>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
