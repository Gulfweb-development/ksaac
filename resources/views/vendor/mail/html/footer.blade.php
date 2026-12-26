@props(['brand' => \App\Support\MailBrand::get()])
<tr>
<td>
<table class="footer" align="center" width="600" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="content-cell" align="center">
<p class="footer-name" style="color: {{ $brand['color'] }};">{{ $brand['name'] }}</p>
@if ($brand['contact'])
<p>@foreach ($brand['contact'] as $item)<span dir="{{ preg_match('/\p{Arabic}/u', $item) ? 'rtl' : 'ltr' }}" style="display: inline-block;">{{ $item }}</span>@unless ($loop->last) &nbsp;·&nbsp; @endunless @endforeach</p>
@endif
<p><a href="{{ $brand['url'] }}" dir="ltr">{{ preg_replace('#^https?://#', '', rtrim($brand['url'], '/')) }}</a></p>
<div class="footer-copy">{{ Illuminate\Mail\Markdown::parse($slot) }}</div>
</td>
</tr>
</table>
</td>
</tr>
