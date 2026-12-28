{{--
A window over the page. The button that opens it needs a script, so what is in it
must also be reachable in another way, or not matter. Write the button next to it:

    <button type="button" class="button" data-opens="cite">…</button>
    <x-dialog id="cite" :title="__('submission.howToCite')">…</x-dialog>
--}}
@props(['id', 'title'])

<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title" {{ $attributes->class('dialog') }}>
    <form method="dialog">
        <button class="dialog-close">
            <span class="sr-only">{{ __('common.close') }}</span>
            <x-icons.close />
        </button>
    </form>
    <h2 class="dialog-title" id="{{ $id }}-title">{{ $title }}</h2>
    <div class="dialog-body">{{ $slot }}</div>
</dialog>
