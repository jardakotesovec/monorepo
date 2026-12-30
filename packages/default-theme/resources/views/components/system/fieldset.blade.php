@props([
    'legend',
    /** Then only screen readers read it */
    'hidesLegend' => false,
])

<fieldset {{ $attributes }}>
    <legend @if ($hidesLegend) class="pkp_screen_reader" @endif>{{ $legend }}</legend>
    <div class="fields">{{ $slot }}</div>
</fieldset>
