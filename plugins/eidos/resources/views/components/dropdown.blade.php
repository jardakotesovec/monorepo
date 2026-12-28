{{--
Opens below a button, without a script.

    <x-dropdown class="article-download" trigger-class="button">
        <x-slot:trigger>…</x-slot>
        …
    </x-dropdown>
--}}
@props(['trigger', 'triggerClass' => 'button'])

<details {{ $attributes->class('dropdown') }} data-closes-outside>
    <summary class="dropdown-trigger {{ $triggerClass }}">{{ $trigger }}</summary>
    <div class="dropdown-content">{{ $slot }}</div>
</details>
