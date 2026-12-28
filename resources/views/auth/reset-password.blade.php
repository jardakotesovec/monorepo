@use('App\Routing\Page')
<x-layout.system :title="__('user.login.resetPassword')">
    <form class="system-form" method="post" action="{{ Page::here('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <input type="hidden" name="email" value="{{ $email }}">
        <p>{{ __('user.login.passwordResetProcessInstructions') }}</p>
        @include('auth.new-password')
        <button class="system-button" type="submit">{{ __('user.login.resetPassword') }}</button>
    </form>
</x-layout.system>
