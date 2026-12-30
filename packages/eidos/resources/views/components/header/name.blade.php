{{-- The logo or, without one, the name. Leads to the home page. --}}
@props([
    /** Of the header that it is in: header-desktop or header-mobile */
    'prefix',
])

<a href="{{ $frame->homeUrl }}" class="tab-focus">
    @if ($frame->logo)
        <img
            class="{{ $prefix }}-logo"
            src="{{ $frame->logo['url'] }}"
            alt="{{ filled($frame->logo['altText']) ? $frame->logo['altText'] : $frame->name }}"
            @if ($frame->logo['width']) width="{{ $frame->logo['width'] }}" height="{{ $frame->logo['height'] }}" @endif
        >
    @else
        <span class="{{ $prefix }}-name {{ $prefix }}-name-{{ $frame->nameSize() }}">{{ $frame->name }}</span>
    @endif
</a>
