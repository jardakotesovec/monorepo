{{--
A row that is moved sideways: by touch, with the keyboard and with the buttons that the script adds.

    <x-carousel :label="__('common.highlights')" :dots="3">
        <li class="carousel-slide">…</li>
    </x-carousel>
--}}
@props([
    'label',
    /** The number of slides, if one fills the row and each gets a dot below that leads to it */
    'dots' => 0,
])

<div {{ $attributes->class('carousel') }} data-carousel>
    <div class="carousel-slides" tabindex="0" role="group" aria-label="{{ $label }}">
        <ol class="carousel-list">{{ $slot }}</ol>
    </div>
    <button class="carousel-button carousel-button-prev" type="button" hidden>
        <x-icons.chevron-left />
        <span class="sr-only">{{ __('common.slide.prev') }}</span>
    </button>
    <button class="carousel-button carousel-button-next" type="button" hidden>
        <x-icons.chevron-right />
        <span class="sr-only">{{ __('common.slide.next') }}</span>
    </button>
    @if ($dots > 1)
        <div class="carousel-dots" hidden>
            @for ($number = 1; $number <= $dots; $number++)
                <button class="carousel-dot" type="button" aria-label="{{ __('plugins.themes.eidos.carousel.slide', ['number' => $number, 'total' => $dots]) }}"></button>
            @endfor
        </div>
    @endif
</div>
