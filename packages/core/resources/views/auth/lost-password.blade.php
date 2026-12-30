@use('Pkp\Core\Queries\RegistrationOffer')
@use('Pkp\Core\Routing\Page')
<x-layout.system :title="__('user.login.resetPassword')">
    <x-system.form :action="Page::here('password.email')">
        <p><x-html :value="__('user.login.resetPasswordInstructions')" /></p>
        <x-system.input name="email" type="email" :label="__('user.login.registeredEmail')" autocomplete="email" />
        @include('auth.captcha', ['form' => 'lost_password'])
        <x-system.buttons>
            <x-system.button>{{ __('user.login.resetPassword') }}</x-system.button>
            @if (RegistrationOffer::isOpen(app(Pkp\Core\Support\CurrentContext::class)->get()))
                <x-system.button :href="Page::here('register')" kind="secondary">{{ __('user.login.registerNewAccount') }}</x-system.button>
            @endif
            <x-system.button :href="Page::here('login')" kind="link">{{ __('user.login') }}</x-system.button>
        </x-system.buttons>
    </x-system.form>
</x-layout.system>
