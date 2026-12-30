{{-- To the form for a new subscription. Without payments to what the journal offers, where readers find whom to write to. --}}
@props(['context', 'kind', 'canPay'])

@if ($canPay)
    <p><a class="action" href="{{ route('subscriptions.create', [$context, $kind]) }}">{{ __('user.subscriptions.purchaseNewSubscription') }}</a></p>
@else
    <p><a href="{{ route('context.about.subscriptions', $context) }}#subscriptionTypes">{{ __('user.subscriptions.viewSubscriptionTypes') }}</a></p>
@endif
