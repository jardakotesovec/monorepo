@use('Pkp\Core\Routing\Page')
<x-layout.system :title="__('user.login.resetPassword')">
    <x-system.form :action="Page::here('password.update')">
        <input type="hidden" name="token" value="{{ $token }}">
        <input type="hidden" name="email" value="{{ $email }}">
        <p>{{ __('user.login.passwordResetProcessInstructions') }}</p>
        @include('auth.new-password')
        <x-system.button>{{ __('user.login.resetPassword') }}</x-system.button>
    </x-system.form>
</x-layout.system>
