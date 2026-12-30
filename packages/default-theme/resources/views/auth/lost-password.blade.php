@use('Pkp\Core\Queries\RegistrationOffer')
@use('Pkp\Core\Routing\Page')
<x-layout.system :title="__('user.login.resetPassword')" :shows-errors="false" class="page_lost_password">
    <p><x-html :value="__('user.login.resetPasswordInstructions')" inline /></p>
    <form class="cmp_form lost_password" id="lostPasswordForm" action="{{ Page::here('password.email') }}" method="post" role="form">
        @csrf
        @foreach (array_unique($errors->all()) as $error)
            <div class="pkp_form_error" role="alert">{{ $error }}</div>
        @endforeach
        <div class="fields">
            <x-system.input name="email" type="email" :label="__('user.login.registeredEmail')" :shows-error="false" autocomplete="email" />
            @include('auth.captcha', ['form' => 'lost_password'])
            <div class="buttons">
                <button class="submit" type="submit">{{ __('user.login.resetPassword') }}</button>
                @if (RegistrationOffer::isOpen(app(Pkp\Core\Support\CurrentContext::class)->get()))
                    <a href="{{ Page::here('register') }}" class="register">{{ __('user.login.registerNewAccount') }}</a>
                @endif
            </div>
        </div>
    </form>
</x-layout.system>
