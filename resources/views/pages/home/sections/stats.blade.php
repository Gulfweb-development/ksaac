{{-- Statistics strip. $data: Stat collection; animated values count up (css .count, "+" suffix → .plus). --}}
<div class="wrap stats-wrap">
    <div class="stats rv">
        @foreach ($data as $stat)
            <div class="stat">
                <div class="num">
                    @if ($stat->animate)
                        <span @class(['count', 'plus' => $stat->suffix === '+']) style="--to:{{ $stat->value }}"></span>@if ($stat->suffix !== '+'){{ $stat->suffix }}@endif
                    @else
                        {{ $stat->value }}{{ $stat->suffix }}
                    @endif
                </div>
                <div class="stat-l">{{ $stat->label }}</div>
            </div>
        @endforeach
    </div>
</div>
