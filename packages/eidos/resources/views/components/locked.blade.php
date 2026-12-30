{{--
Tells a reader who has no access what helps. What can be bought here goes into `actions`.

    <x-locked :subscriptions-url="…">
        …
        <x-slot:actions><form …></form></x-slot>
    </x-locked>
--}}
@props([
    /** Null if the journal does not sell subscriptions */
    'subscriptionsUrl' => null,
    'actions' => null,
])

<x-notice {{ $attributes->class('locked') }}>
    <p>{{ $slot }}</p>
    <x-slot:actions>
        {{ $actions }}
        @if ($subscriptionsUrl)
            <a class="button" href="{{ $subscriptionsUrl }}">{{ __('about.subscriptions') }}</a>
        @endif
        @guest
            <a class="button" href="{{ Pkp\Core\Routing\Page::here('login', ['source' => parse_url(url(request()->path()), PHP_URL_PATH)]) }}">{{ __('navigation.login') }}</a>
        @endguest
    </x-slot>
</x-notice>
