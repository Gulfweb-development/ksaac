{{-- Form field wrapper (design .field): label with optional required mark, the control (slot, id "f-{name}"), Livewire validation error. --}}
@props(['name', 'label', 'required' => false, 'full' => false])
<div @class(['field', 'full' => $full])>
    <label for="f-{{ $name }}">{{ $label }}@if ($required) <span class="req">*</span>@endif</label>
    {{ $slot }}
    @error($name)
        <p class="field-err" role="alert">{{ $message }}</p>
    @enderror
</div>
