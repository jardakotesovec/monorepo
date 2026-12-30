{{--
A window over the page. The button that opens it needs a script, so what is in it
must also be reachable in another way, or not matter. Write the button next to it:

    <button type="button" class="cmp_button" data-opens="cite">…</button>
    <x-dialog id="cite" :title="__('submission.howToCite')">…</x-dialog>

Without buttons of its own it has a cross that closes it.
--}}
@props([
    'id',
    'title',
    /** "large" or "default", which is smaller */
    'size' => 'large',
    /** Buttons below the text; one of them has to close it: <form method="dialog"> */
    'actions' => null,
])

<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title" {{ $attributes->class("PkpDialog__content PkpDialog__content--$size") }}>
    @if (! $actions)
        <form method="dialog">
            <button class="PkpDialog__close">
                <span class="fa fa-times" aria-hidden="true"></span>
                <span class="pkp_screen_reader">{{ __('common.close') }}</span>
            </button>
        </form>
    @endif
    <h2 class="PkpDialog__title" id="{{ $id }}-title">{{ $title }}</h2>
    <div class="PkpDialog__body">{{ $slot }}</div>
    @if ($actions)
        <div class="PkpDialog__actionButtons">{{ $actions }}</div>
    @endif
</dialog>
