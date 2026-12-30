{{-- The subscriptions of the reader, with what can be paid. --}}
@props([
    /** @var iterable<App\Models\Subscription> */
    'subscriptions',
    /** @var Pkp\Core\Models\Context */
    'context',
    'canPay',
    'ofInstitutions' => false,
    /** Another one can be bought in place of one that has ended */
    'canReplace' => false,
])

<table class="cmp_table">
    <tr>
        <th>{{ __('user.subscriptions.form.typeId') }}</th>
        @if ($ofInstitutions)
            <th>{{ __('user.subscriptions.form.institutionName') }}</th>
        @endif
        <th>{{ __('subscriptions.status') }}</th>
        @if ($canPay)
            <th></th>
        @endif
    </tr>
    @foreach ($subscriptions as $subscription)
        <tr>
            <td><x-text :value="$subscription->type->name" /></td>
            @if ($ofInstitutions)
                <td>{{ $subscription->institutionalSubscription?->institution->name }}</td>
            @endif
            <td><x-subscription-status :$subscription /></td>
            @if ($canPay)
                <td>
                    @if ($subscription->isPayable() || $subscription->isRenewable())
                        <form method="post" action="{{ route('subscriptions.pay', [$context, $subscription]) }}">
                            @csrf
                            <button class="cmp_button" type="submit">{{ $subscription->isPayable() ? __('user.subscriptions.purchase') : __('user.subscriptions.renew') }}</button>
                        </form>
                    @endif
                    @if ($canReplace && $subscription->isReplaceable() && ! $subscription->isPayable())
                        <a class="cmp_button" href="{{ route('subscriptions.create', [$context, 'individual']) }}">{{ __('user.subscriptions.purchase') }}</a>
                    @endif
                </td>
            @endif
        </tr>
    @endforeach
</table>
