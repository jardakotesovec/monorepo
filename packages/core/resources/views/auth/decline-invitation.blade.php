<x-layout.system :title="__('invitation.decline.confirm.title')">
    <x-system.form :action="Pkp\Core\Routing\Page::here('invitation.decline.store')">
        <input type="hidden" name="id" value="{{ $invitation->id }}">
        <input type="hidden" name="key" value="{{ $key }}">
        <p>{{ __('invitation.decline.confirm.description') }}</p>
        <x-system.button>{{ __('invitation.decline.confirm') }}</x-system.button>
    </x-system.form>
</x-layout.system>
