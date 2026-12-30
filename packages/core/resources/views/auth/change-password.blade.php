@use('Pkp\Core\Routing\Page')
<x-layout.system :title="__('user.changePassword')">
    <x-system.form :action="Page::here('password.replace')">
        <p>{{ __('account.chooseOwnPassword') }}</p>
        @include('auth.new-password')
        <x-system.button>{{ __('user.changePassword') }}</x-system.button>
    </x-system.form>
</x-layout.system>
