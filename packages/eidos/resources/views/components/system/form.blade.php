@props(['action'])

<form {{ $attributes->class('system-form') }} method="post" action="{{ $action }}">
    @csrf
    {{ $slot }}
</form>
