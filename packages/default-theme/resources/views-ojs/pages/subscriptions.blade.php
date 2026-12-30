<x-layout.basic :$head :title="__('about.subscriptions')" class="page_subscriptions">
    <x-subscription-contact :$context />
    <a id="subscriptionTypes"></a>
    @if ($types->has('individual'))
        <div class="subscriptions_institutional">
            <x-subscription-types kind="individual" :types="$types['individual']" />
        </div>
        @if ($canBuy && auth()->check())
            <div class="subscriptions_individual_purchase"><a class="action" href="{{ route('subscriptions.create', [$context, 'individual']) }}">{{ __('user.subscriptions.purchaseNewSubscription') }}</a></div>
        @endif
    @endif
    @if ($types->has('institutional'))
        <x-subscription-types kind="institutional" :types="$types['institutional']" />
        @if ($canBuy && auth()->check())
            <div class="subscriptions_institutional_purchase"><a class="action" href="{{ route('subscriptions.create', [$context, 'institutional']) }}">{{ __('user.subscriptions.purchaseNewSubscription') }}</a></div>
        @endif
    @endif
</x-layout.basic>
