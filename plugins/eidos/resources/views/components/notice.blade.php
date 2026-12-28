{{--
A box that stands out, with what to do on its side.

    <x-notice>
        <x-slot:title><h2>…</h2></x-slot>
        …
        <x-slot:actions><a class="button" href="…">…</a></x-slot>
    </x-notice>
--}}
@props(['title' => null, 'actions' => null])

<div {{ $attributes->class(['notice', 'notice-with-actions' => $actions !== null]) }}>
    <div class="notice-content">
        @if ($title)
            <div class="notice-title">{{ $title }}</div>
        @endif
        {{ $slot }}
    </div>
    @if ($actions)
        <div class="notice-actions">{{ $actions }}</div>
    @endif
</div>
