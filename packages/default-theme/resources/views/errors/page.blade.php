{{-- Something is not there or not for this reader. The website itself works. --}}
<x-layout.basic :head="Pkp\Core\Website\Head::page($title)->noIndex()" :$title class="page_message">
    <div class="description"><p>{{ $message }}</p></div>
    @if ($status === 403 && ! auth()->check())
        <p><a href="{{ Pkp\Core\Routing\Page::here('login') }}">{{ __('user.login') }}</a></p>
    @endif
    <div class="cmp_back_link"><a href="{{ $homeUrl }}">{{ __('navigation.home') }}</a></div>
</x-layout.basic>
