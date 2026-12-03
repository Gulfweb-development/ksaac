{{-- Google snippet preview per language, updated as the editor types (reads Livewire state client-side). --}}
@php
    $seo = $getStatePath();
    $root = \Illuminate\Support\Str::beforeLast($seo, '.');
    [$titleMin, $titleMax, $descMin, $descMax] = $limits;
@endphp
<div
    x-data="{
        read(path) { return path.split('.').reduce((o, k) => (o == null ? undefined : o[k]), $wire) },
        plain(v) { return typeof v === 'string' ? v.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim() : '' },
        title(l) {
            const custom = this.plain(this.read(@js($seo) + '.title.' + l));
            if (custom) return custom;
            const t = this.plain(this.read(@js($root) + '.title.' + l));
            return t ? @js($template).replace('%title%', t) : '';
        },
        desc(l) {
            return this.plain(this.read(@js($seo) + '.description.' + l))
                || (@js($config['description']) ? this.plain(this.read(@js($root) + '.' + @js($config['description']) + '.' + l)) : '');
        },
        slug() { return this.plain(this.read(@js($root) + '.slug')) || this.plain(this.read(@js($seo) + '.slug')) || '…' },
        status(len, min, max) {
            if (len >= min && len <= max) return 'good';
            return len > 0 && len >= min * 0.6 && len <= max * 1.15 ? 'warn' : 'bad';
        },
        colors: { good: 'rgb(22 163 74)', warn: 'rgb(234 88 12)', bad: 'rgb(220 38 38)' },
    }"
    style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:1rem"
>
    @foreach (config('app.supported_locales') as $locale)
        <div dir="{{ config('app.directions')[$locale] }}" style="border:1px solid rgb(128 128 128 / .25);border-radius:.75rem;padding:1rem;background:rgb(128 128 128 / .04)">
            <div style="font-size:.7rem;font-weight:600;letter-spacing:.04em;text-transform:uppercase;opacity:.55;margin-bottom:.6rem">
                {{ __('Google preview') }} · {{ config('app.locale_labels')[$locale] }}
            </div>
            <div dir="ltr" style="font-size:.78rem;color:rgb(32 33 36 / .75);overflow:hidden;text-overflow:ellipsis;white-space:nowrap" class="dark:text-gray-400">
                {{ $url }}<span x-text="slug()"></span>
            </div>
            <div x-text="title(@js($locale)) || @js(__('Add a title'))"
                 style="font-size:1.15rem;line-height:1.35;color:#1a0dab;margin:.2rem 0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:600px"
                 class="dark:text-blue-400"></div>
            <div x-text="desc(@js($locale)) || @js(__('Add a meta description so Google shows your own summary.'))"
                 style="font-size:.85rem;line-height:1.5;color:#4d5156;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden"
                 class="dark:text-gray-300"></div>

            @foreach ([['title', __('Title'), $titleMin, $titleMax], ['desc', __('Description'), $descMin, $descMax]] as [$fn, $label, $min, $max])
                @php $len = $fn.'('.\Illuminate\Support\Js::from($locale).').length'; @endphp
                <div style="margin-top:.75rem">
                    <div style="display:flex;justify-content:space-between;font-size:.72rem;opacity:.7">
                        <span>{{ $label }}</span>
                        <span dir="ltr" x-text="{{ $len }} + ' / {{ $max }}'"></span>
                    </div>
                    <div style="height:.35rem;border-radius:999px;background:rgb(128 128 128 / .2);overflow:hidden;margin-top:.2rem">
                        <div :style="`height:100%;border-radius:999px;transition:width .2s;width:${Math.min(100, {{ $len }} / {{ $max }} * 100)}%;background:${colors[status({{ $len }}, {{ $min }}, {{ $max }})]}`"></div>
                    </div>
                </div>
            @endforeach
        </div>
    @endforeach
</div>
