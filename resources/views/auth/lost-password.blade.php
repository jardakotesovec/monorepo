@use('App\Queries\RegistrationOffer')
@use('App\Routing\Page')
<x-layout.system :title="__('user.login.resetPassword')">
    <form class="system-form" method="post" action="{{ Page::here('password.email') }}">
        @csrf
        <p><x-html :value="__('user.login.resetPasswordInstructions')" /></p>
        <x-system.input name="email" type="email" :label="__('user.login.registeredEmail')" autocomplete="email" />
        @include('auth.captcha', ['form' => 'lost_password'])
        <div class="system-form-buttons">
            <button class="system-button" type="submit">{{ __('user.login.resetPassword') }}</button>
            @if (RegistrationOffer::isOpen(app(App\Support\CurrentJournal::class)->get()))
                <a class="system-button-secondary" href="{{ Page::here('register') }}">{{ __('user.login.registerNewAccount') }}</a>
            @endif
            <a class="system-button-link" href="{{ Page::here('login') }}">{{ __('user.login') }}</a>
        </div>
    </form>
</x-layout.system>
