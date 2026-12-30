<x-sidebar.block class="block_subscription" :title="__('plugins.block.subscription.blockTitle')">
    @if ($institution && ! $subscription?->isInForce())
        <p>{{ __('plugins.block.subscription.providedBy', ['institutionName' => $institution->name]) }}</p>
        <p>{{ __('plugins.block.subscription.comingFromIP', ['ip' => $ip]) }}</p>
    @elseif ($subscription)
        <p class="subscription_name"><x-text :value="$subscription->type->name" /></p>
        @if (filled($subscription->membership))
            <p class="subscription_membership">({{ $subscription->membership }})</p>
        @endif
        <x-subscription-status :$subscription element="p" />
    @elseif ($reader === null)
        <p>{{ __('plugins.block.subscription.loginToVerifySubscription') }}</p>
    @endif
    @if ($reader && ($institution || $subscription))
        <p><a href="{{ $subscriptionsUrl }}">{{ __('user.subscriptions.mySubscriptions') }}</a></p>
    @elseif ($reader)
        <p>
            {{ __('plugins.block.subscription.subscriptionRequired') }}
            <a href="{{ $aboutUrl }}">{{ __('plugins.block.subscription.subscriptionRequired.learnMore') }}</a>
        </p>
    @endif
</x-sidebar.block>
