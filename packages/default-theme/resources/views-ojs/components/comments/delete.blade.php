@props(['comment', 'action'])

<x-dialog id="delete-{{ $comment->id }}" size="default" :title="__('userComment.deleteComment')">
    {{ __('userComment.deleteCommentConfirmation') }}
    <x-slot:actions>
        <form method="post" action="{{ $action }}">
            @csrf
            @method('delete')
            <button class="PkpButton">{{ __('common.delete') }}</button>
        </form>
        <form method="dialog"><button class="PkpButton">{{ __('common.cancel') }}</button></form>
    </x-slot>
</x-dialog>
