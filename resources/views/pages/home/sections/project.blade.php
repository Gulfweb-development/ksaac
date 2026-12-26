{{-- Featured (or latest) project banner. $data: Project. --}}
<section style="padding:0 0 96px">
    <div class="wrap">
        <div class="project rv">
            <div class="blob ring" style="width:340px;height:340px;top:-120px;left:-80px;border:2px dashed rgba(255,255,255,.25)" aria-hidden="true"></div>
            <div class="blob" style="width:220px;height:220px;bottom:-110px;left:180px;background:rgba(34,166,222,.35)" aria-hidden="true"></div>
            <div style="position:relative">
                @if ($kicker)
                    <span class="eyebrow" style="color:#D6ECFA">{{ $kicker }}</span>
                @endif
                <h2 class="h2" style="font-size:32px;max-width:720px">{{ $data->title }}</h2>
                @if ($data->summary)
                    <p style="font-size:17px;color:#DCEBF7;margin-top:12px;max-width:640px">{{ $data->summary }}</p>
                @endif
            </div>
            <a href="{{ localized_url('projects/'.$data->slug) }}" class="btn" style="background:#fff;color:#1B5FAA;position:relative">{{ __('Project details') }} <x-site.icon name="arrow" /></a>
        </div>
    </div>
</section>
