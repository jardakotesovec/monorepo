@props(['action'])

<form {{ $attributes->class('cmp_form') }} method="post" action="{{ $action }}">
    @csrf
    {{ $slot }}
</form>
