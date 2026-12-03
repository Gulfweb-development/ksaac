{{-- SEO checklist per language (server-side, refreshes when an SEO field loses focus). --}}
@php
    $icons = ['good' => ['✓', 'rgb(22 163 74)'], 'warn' => ['!', 'rgb(234 88 12)'], 'bad' => ['✕', 'rgb(220 38 38)']];
@endphp
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:1rem">
    @forelse ($checks as $locale => $items)
        <div>
            <div style="font-size:.7rem;font-weight:600;letter-spacing:.04em;text-transform:uppercase;opacity:.55;margin-bottom:.5rem">
                {{ __('SEO checklist') }} · {{ config('app.locale_labels')[$locale] }}
            </div>
            <ul style="display:flex;flex-direction:column;gap:.35rem;margin:0;padding:0;list-style:none;font-size:.85rem">
                @foreach ($items as $item)
                    @continue($item['status'] === null)
                    <li style="display:flex;align-items:center;gap:.5rem">
                        <span aria-hidden="true" style="display:inline-grid;place-items:center;flex:none;width:1.15rem;height:1.15rem;border-radius:999px;font-size:.7rem;font-weight:700;color:#fff;background:{{ $icons[$item['status']][1] }}">{{ $icons[$item['status']][0] }}</span>
                        <span><span style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap">{{ __(ucfirst($item['status'])) }}:</span> {{ $item['label'] }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @empty
        <p style="font-size:.85rem;opacity:.6">{{ __('Add a title to see the SEO checklist.') }}</p>
    @endforelse
</div>
