@props([
    'href',
    /** Cut a long text instead of breaking it into lines */
    'truncate' => false,
])

<a href="{{ $href }}" {{ $attributes->class(['arrow-link', 'arrow-link-truncate' => $truncate]) }}>
    <span class="arrow-link-text">{{ $slot }}</span>
    <x-icons.arrow-right />
</a>
