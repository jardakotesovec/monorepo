{{-- Something is not there or not for this reader. The website itself works. --}}
<x-layout.basic :head="Pkp\Core\Website\Head::page($title)->noIndex()" :$title>
    <p>{{ $message }}</p>
    @if ($status === 403 && ! auth()->check())
        <p><a class="link" href="{{ Pkp\Core\Routing\Page::here('login') }}">{{ __('user.login') }}</a></p>
    @endif
    <p><a class="link" href="{{ $homeUrl }}">{{ __('navigation.home') }}</a></p>
</x-layout.basic>
