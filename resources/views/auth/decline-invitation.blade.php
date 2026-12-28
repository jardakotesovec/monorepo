<x-layout.system :title="__('invitation.decline.confirm.title')">
    <form class="system-form" method="post" action="{{ App\Routing\Page::here('invitation.decline.store') }}">
        @csrf
        <input type="hidden" name="id" value="{{ $invitation->id }}">
        <input type="hidden" name="key" value="{{ $key }}">
        <p>{{ __('invitation.decline.confirm.description') }}</p>
        <button class="system-button" type="submit">{{ __('invitation.decline.confirm') }}</button>
    </form>
</x-layout.system>
