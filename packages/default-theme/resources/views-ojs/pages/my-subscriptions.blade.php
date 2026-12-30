@use('App\Enums\SubscriptionStatus')
<x-layout.basic :$head :title="__('user.subscriptions.mySubscriptions')" class="page_user_subscriptions">
    <x-subscription-contact :$context />

    @if ($canPay)
        <div class="my_subscription_payments">
            <h3>{{ __('user.subscriptions.subscriptionStatus') }}</h3>
            <p>{{ __('user.subscriptions.statusInformation') }}</p>
            <table class="cmp_table">
                <tr>
                    <th>{{ __('user.subscriptions.status') }}</th>
                    <th>{{ __('user.subscriptions.statusDescription') }}</th>
                </tr>
                @foreach (SubscriptionStatus::cases() as $status)
                    @if ($status->explanation() !== null)
                        <tr>
                            <td>{{ $status->label() }}</td>
                            <td>{{ $status->explanation() }}</td>
                        </tr>
                    @endif
                @endforeach
            </table>
        </div>
    @endif

    @if ($subscriptions->has('individual') || in_array('individual', $offered, true))
        <div class="my_subscription_individual">
            <h3>{{ __('user.subscriptions.individualSubscriptions') }}</h3>
            <p>{{ __('subscriptions.individualDescription') }}</p>
            @if ($subscriptions->has('individual'))
                <x-my-subscriptions :subscriptions="$subscriptions['individual']" :$context :$canPay :can-replace="in_array('individual', $offered, true)" />
            @else
                <x-subscribe-link :$context kind="individual" :$canPay />
            @endif
        </div>
    @endif

    @if ($subscriptions->has('institutional') || in_array('institutional', $offered, true))
        <div class="my_subscriptions_institutional">
            <h3>{{ __('user.subscriptions.institutionalSubscriptions') }}</h3>
            <p>
                {{ __('subscriptions.institutionalDescription') }}
                @if ($canPay)
                    <x-html :value="__('subscriptions.institutionalOnlinePaymentDescription')" />
                @endif
            </p>
            @if ($subscriptions->has('institutional'))
                <x-my-subscriptions :subscriptions="$subscriptions['institutional']" :$context :$canPay of-institutions />
            @endif
            @if (in_array('institutional', $offered, true))
                <x-subscribe-link :$context kind="institutional" :$canPay />
            @endif
        </div>
    @endif
</x-layout.basic>
