<x-filament-widgets::widget>
    <x-filament::section :heading="__('SEO health')" :description="__('Published content that needs attention, weakest first.')" icon="heroicon-o-magnifying-glass">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:.75rem;margin-bottom:1rem">
            @foreach ([
                'description' => [__('Missing meta description'), 'rgb(234 88 12)'],
                'image' => [__('No image'), 'rgb(234 88 12)'],
                'weak' => [__('Weak SEO score'), 'rgb(220 38 38)'],
            ] as $key => [$label, $color])
                <div style="border:1px solid rgb(128 128 128 / .2);border-radius:.75rem;padding:.75rem 1rem">
                    <div style="font-size:.75rem;opacity:.65">{{ $label }}</div>
                    <div style="font-size:1.5rem;font-weight:700;font-variant-numeric:tabular-nums;color:{{ $counts[$key] ? $color : 'rgb(22 163 74)' }}">
                        {{ number_format($counts[$key]) }}<span style="font-size:.8rem;font-weight:500;opacity:.55"> / {{ number_format($total) }}</span>
                    </div>
                </div>
            @endforeach
        </div>

        @if ($rows->isEmpty())
            <p style="padding:1.5rem 0;text-align:center;font-size:.875rem;opacity:.6">{{ __('All published content looks good.') }}</p>
        @else
            <ul style="display:flex;flex-direction:column;margin:0;padding:0;list-style:none">
                @foreach ($rows as $row)
                    <li style="border-top:1px solid rgb(128 128 128 / .15)">
                        <a href="{{ $row['url'] }}" style="display:flex;align-items:center;gap:.75rem;padding:.6rem .25rem;font-size:.875rem" class="hover:bg-gray-50 dark:hover:bg-white/5">
                            <x-filament::badge :color="\App\Support\Seo\SeoAnalyzer::color($row['score'])" style="min-width:2.5rem;justify-content:center">{{ $row['score'] }}</x-filament::badge>
                            <span style="flex:1;min-width:0">
                                <span style="display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-weight:500">{{ $row['title'] ?: '—' }}</span>
                                <span style="font-size:.75rem;opacity:.6">{{ $row['type'] }}</span>
                            </span>
                            <span style="display:flex;flex-wrap:wrap;gap:.35rem;justify-content:flex-end">
                                @if ($row['no_description'])
                                    <x-filament::badge color="warning" size="sm">{{ __('No description') }}</x-filament::badge>
                                @endif
                                @if ($row['no_image'])
                                    <x-filament::badge color="warning" size="sm">{{ __('No image') }}</x-filament::badge>
                                @endif
                                @if ($row['weak'])
                                    <x-filament::badge color="danger" size="sm">{{ __('Weak score') }}</x-filament::badge>
                                @endif
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
