<div class="bphoto">
    @if ($photo = media_url($member->getFirstMedia('photo')))
        <img src="{{ $photo }}" alt="{{ $member->name }}" loading="lazy" decoding="async">
    @else
        <span style="position:absolute;inset:0;display:grid;place-items:center;color:#8FB3D1"><x-site.icon name="users" size="40" /></span>
    @endif
</div>
