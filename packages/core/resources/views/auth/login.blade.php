@use('Pkp\Core\Queries\RegistrationOffer')
@use('Pkp\Core\Routing\Page')
<x-layout.system :title="__('user.login')">
    <x-slot:lead><x-html :value="__('site.signInTo', ['to' => Page::linkToHome()])" /></x-slot>
    <x-slot-for name="login.before" />
    <x-system.form :action="Page::here('login.store')">
        <input type="hidden" name="source" value="{{ old('source', $source) }}">

        <x-system.input name="username" :value="session('username')" :label="__('user.usernameOrEmail')" autocomplete="username" />
        <x-system.input name="password" type="password" :label="__('user.password')" autocomplete="current-password">
            <div><a class="system-link" href="{{ Page::here('password.request') }}">{{ __('user.login.forgotPassword') }}</a></div>
        </x-system.input>
        <x-system.checkbox name="remember">{{ __('user.login.rememberUsernameAndPassword') }}</x-system.checkbox>
        @include('auth.captcha', ['form' => 'login'])

        <x-system.buttons>
            <x-system.button>{{ __('user.login') }}</x-system.button>
            @if (RegistrationOffer::isOpen(app(Pkp\Core\Support\CurrentContext::class)->get()))
                <x-system.button :href="Page::here('register', array_filter(['source' => $wanted]))" kind="secondary">{{ __('user.login.registerNewAccount') }}</x-system.button>
            @endif
        </x-system.buttons>
    </x-system.form>
    <x-slot-for name="login.after" />
</x-layout.system>
