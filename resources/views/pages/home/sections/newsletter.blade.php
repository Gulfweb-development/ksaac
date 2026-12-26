{{-- Newsletter signup (Livewire: components/site/⚡newsletter). --}}
<section id="newsletter" style="padding:0 0 80px">
    <div class="wrap">
        <div class="nl rv">
            <svg class="nl-plane" width="220" height="120" viewBox="0 0 220 120" fill="none" aria-hidden="true">
                <path d="M6 104c34-6 58-22 74-44s40-34 70-30" stroke="#9CC9E8" stroke-width="2" stroke-dasharray="5 7" stroke-linecap="round"></path>
                <path d="M150 30l62-24-22 58-14-20-26-14z" stroke="#1B5FAA" stroke-width="2.2" stroke-linejoin="round" fill="#fff"></path>
                <path d="M176 44l36-38" stroke="#1B5FAA" stroke-width="2.2" stroke-linecap="round"></path>
            </svg>
            <div class="dotgrid" aria-hidden="true"></div>
            <span class="nl-ic" aria-hidden="true"><x-site.icon name="mail" size="26" stroke-width="1.7" /></span>
            <h2 class="h2" style="text-align:center;font-size:28px;margin-top:12px !important">{{ $title }}</h2>
            @if ($subtitle)
                <p class="lead" style="text-align:center;max-width:540px;margin-top:4px !important;font-size:16px">{{ $subtitle }}</p>
            @endif
            <livewire:site.newsletter />
        </div>
    </div>
</section>
