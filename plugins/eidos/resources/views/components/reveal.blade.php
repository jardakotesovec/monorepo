{{--
Shows the beginning of a long text and a button for the rest. Without JavaScript all of it shows.

    <x-reveal :lines="15"><x-html :value="$issue->description" /></x-reveal>
--}}
@props([
    /** Height of the beginning, in em */
    'lines' => 20,
    'label' => __('common.readMore'),
])

<div {{ $attributes->class('reveal') }} data-reveal="{{ $lines }}">
    {{ $slot }}
    <button class="reveal-link" type="button" hidden>
        {{ $label }}
        <x-icons.chevron-down />
    </button>
</div>
