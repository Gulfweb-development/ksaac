{{-- $brand: 'jac' or 'ksaac' key (ksaac app; a notification sets it with ->markdown('notifications::email', ['brand' => 'jac'])). The JAC app always uses its own. --}}
@props(['brand' => null])
@php $b = \App\Support\MailBrand::get($brand); @endphp
<x-mail::layout :brand="$b">
{{-- Header --}}
<x-slot:header>
<x-mail::header :url="$b['url']" :brand="$b">
{{ $b['name'] }}
</x-mail::header>
</x-slot:header>

{{-- Body --}}
{!! $slot !!}

{{-- Subcopy --}}
@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

{{-- Footer --}}
<x-slot:footer>
<x-mail::footer :brand="$b">
{{ $b['copyright'] ?: '© '.date('Y').' '.$b['name'] }}
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
