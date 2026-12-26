{{-- Publications marquee. $data: Publication collection (featured first). --}}
<section class="sec pubs" style="padding-top:72px;background:#1B5FAA;position:relative;overflow:hidden">
    <div class="blob ring" style="width:420px;height:420px;top:-200px;left:-140px;border:2px dashed rgba(255,255,255,.22)" aria-hidden="true"></div>
    <div class="blob" style="width:320px;height:320px;bottom:-180px;right:-90px;background:rgba(34,166,222,.35)" aria-hidden="true"></div>
    <div class="wrap">
        <x-site.section-head :eyebrow="$kicker" :title="$title" :lead="$subtitle" :link="localized_url('publications')" :link-label="__('View all')" />
    </div>
    <x-site.marquee :label="$title">
        @foreach ($data as $publication)
            <x-site.book-card :publication="$publication" :index="$loop->index" />
        @endforeach
    </x-site.marquee>
</section>
