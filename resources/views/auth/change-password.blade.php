@use('App\Routing\Page')
<x-layout.system :title="__('user.changePassword')">
    <form class="system-form" method="post" action="{{ Page::here('password.replace') }}">
        @csrf
        <p>{{ __('account.chooseOwnPassword') }}</p>
        @include('auth.new-password')
        <button class="system-button" type="submit">{{ __('user.changePassword') }}</button>
    </form>
</x-layout.system>
