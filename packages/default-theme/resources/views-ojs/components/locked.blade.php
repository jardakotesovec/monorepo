{{-- Tells a reader who has no access what helps. What can be bought here goes into the slot. --}}
@props([
    /** Null if the journal does not sell subscriptions */
    'subscriptionsUrl' => null,
])

<div class="cmp_notification notice">{{ $slot->isEmpty() ? __('reader.subscriptionAccess') : __('reader.subscriptionOrFeeAccess') }}</div>
{{ $slot }}
@if ($subscriptionsUrl)
    <p><a href="{{ $subscriptionsUrl }}">{{ __('about.subscriptions') }}</a></p>
@endif
@guest
    <p><a href="{{ Pkp\Core\Routing\Page::here('login', ['source' => parse_url(url(request()->path()), PHP_URL_PATH)]) }}">{{ __('navigation.login') }}</a></p>
@endguest
