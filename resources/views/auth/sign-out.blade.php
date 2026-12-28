<x-layout.system :$title>
    <form class="system-form" method="post" action="{{ App\Routing\Page::here('logout') }}">
        @csrf
        <p>{{ $message }}</p>
        <button class="system-button" type="submit">{{ __('user.logOut') }}</button>
    </form>
</x-layout.system>
