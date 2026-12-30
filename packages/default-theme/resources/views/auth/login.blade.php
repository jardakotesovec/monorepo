@use('Pkp\Core\Queries\RegistrationOffer')
@use('Pkp\Core\Routing\Page')
<x-layout.system :title="__('user.login')" :shows-errors="false" class="page_login">
    <x-slot-for name="login.before" />
    <p><x-html :value="__('common.requiredField')" trusted /></p>
    <form class="cmp_form login" id="login" method="post" action="{{ Page::here('login.store') }}" role="form">
        @csrf
        @foreach (array_unique($errors->all()) as $error)
            <div class="pkp_form_error" role="alert">{{ $error }}</div>
        @endforeach
        <input type="hidden" name="source" value="{{ old('source', $source) }}">

        <fieldset class="fields">
            <legend class="pkp_screen_reader">{{ __('user.login') }}</legend>
            <x-system.input name="username" :value="session('username')" :label="__('user.usernameOrEmail')" :shows-error="false" autocomplete="username" />
            <x-system.input name="password" type="password" :label="__('user.password')" :shows-error="false" autocomplete="current-password">
                <a href="{{ Page::here('password.request') }}">{{ __('user.login.forgotPassword') }}</a>
            </x-system.input>
            <div class="remember checkbox">
                <x-system.checkbox name="remember" :checked="old('username') === null || old('remember')"><span class="label">{{ __('user.login.rememberUsernameAndPassword') }}</span></x-system.checkbox>
            </div>
            @include('auth.captcha', ['form' => 'login'])
            <div class="buttons">
                <button class="submit" type="submit">{{ __('user.login') }}</button>
                @if (RegistrationOffer::isOpen(app(Pkp\Core\Support\CurrentContext::class)->get()))
                    <a href="{{ Page::here('register', array_filter(['source' => $wanted])) }}" class="register">{{ __('user.login.registerNewAccount') }}</a>
                @endif
            </div>
        </fieldset>
    </form>
    <x-slot-for name="login.after" />
</x-layout.system>
