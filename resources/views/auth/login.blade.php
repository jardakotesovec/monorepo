@use('App\Queries\RegistrationOffer')
@use('App\Routing\Page')
<x-layout.system :title="__('user.login')">
    <x-slot:lead><x-html :value="__('plugins.themes.eidos.loginTo', ['to' => Page::linkToHome()])" /></x-slot>
    <x-slot-for name="login.before" />
    <form class="system-form" method="post" action="{{ Page::here('login.store') }}">
        @csrf
        <input type="hidden" name="source" value="{{ old('source', $source) }}">

        <x-system.input name="username" :value="session('username')" :label="__('user.usernameOrEmail')" autocomplete="username" />
        <x-system.input name="password" type="password" :label="__('user.password')" autocomplete="current-password">
            <div><a class="system-link" href="{{ Page::here('password.request') }}">{{ __('user.login.forgotPassword') }}</a></div>
        </x-system.input>
        <x-system.checkbox name="remember">{{ __('user.login.rememberUsernameAndPassword') }}</x-system.checkbox>
        @include('auth.captcha', ['form' => 'login'])

        <div class="system-form-buttons">
            <button class="system-button" type="submit">{{ __('user.login') }}</button>
            @if (RegistrationOffer::isOpen(app(App\Support\CurrentJournal::class)->get()))
                <a class="system-button-secondary" href="{{ Page::here('register', array_filter(['source' => $wanted])) }}">{{ __('user.login.registerNewAccount') }}</a>
            @endif
        </div>
    </form>
    <x-slot-for name="login.after" />
</x-layout.system>
