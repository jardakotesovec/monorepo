{{--
Sends a form, or leads somewhere if it has an address.

    <x-system.button>{{ __('user.login') }}</x-system.button>
    <x-system.button :href="$url" kind="secondary">…</x-system.button>
--}}
@props([
    'href' => null,
    /** What it is beside the most important one: "secondary" or "link" */
    'kind' => null,
])

@if ($href === null)
    <button class="system-button" type="submit">{{ $slot }}</button>
@else
    <a class="{{ $kind === null ? 'system-button' : "system-button-$kind" }}" href="{{ $href }}">{{ $slot }}</a>
@endif
