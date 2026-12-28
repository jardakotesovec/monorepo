@props(['legend'])

<fieldset {{ $attributes->class('system-form-fieldset') }}>
    <legend class="system-form-legend">{{ $legend }}</legend>
    {{ $slot }}
</fieldset>
