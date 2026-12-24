@props(['url', 'brand' => \App\Support\MailBrand::get()])
<tr>
<td class="header" align="center">
<a href="{{ $url }}" style="display: inline-block; text-decoration: none;">
<img src="{{ $brand['logo'] }}" class="logo" alt="{{ $brand['name'] }}" height="72" style="height: 72px; width: auto; max-height: 72px; border: 0;">
<span class="brand-name" style="display: block; color: {{ $brand['color'] }};">{{ $brand['name'] }}</span>
@if ($brand['tagline'])
<span class="brand-tagline" style="display: block;">{{ $brand['tagline'] }}</span>
@endif
</a>
</td>
</tr>
