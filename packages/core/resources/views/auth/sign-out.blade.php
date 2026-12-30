<x-layout.system :$title>
    <x-system.form :action="Pkp\Core\Routing\Page::here('logout')">
        <p>{{ $message }}</p>
        <x-system.button>{{ __('user.logOut') }}</x-system.button>
    </x-system.form>
</x-layout.system>
