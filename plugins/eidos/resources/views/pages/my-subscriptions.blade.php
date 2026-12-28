<x-layout.basic :$head :title="__('user.subscriptions.mySubscriptions')" class="page-subscriptions">
    <x-subscription-contact :$journal />

    @foreach (['individual', 'institutional'] as $kind)
        @if ($subscriptions->has($kind) || in_array($kind, $offered, true))
            <section class="page-subscriptions-kind" aria-labelledby="{{ $kind }}">
                <h2 class="page-subscriptions-title" id="{{ $kind }}">{{ __("user.subscriptions.{$kind}Subscriptions") }}</h2>
                <p>
                    {{ __("subscriptions.{$kind}Description") }}
                    @if ($canPay && $kind === 'institutional')
                        <x-html :value="__('subscriptions.institutionalOnlinePaymentDescription')" />
                    @endif
                </p>

                @if ($subscriptions->has($kind))
                    <ul class="plain-list subscription-list">
                        @foreach ($subscriptions[$kind] as $subscription)
                            <li class="subscription-item">
                                <div class="subscription-item-text">
                                    @if ($institution = $subscription->institutionalSubscription?->institution)
                                        <h3 class="subscription-item-title">{{ $institution->name }}</h3>
                                        <p><x-text :value="$subscription->type->name" /></p>
                                    @else
                                        <h3 class="subscription-item-title"><x-text :value="$subscription->type->name" /></h3>
                                    @endif
                                    @if (filled($subscription->membership))
                                        <p>{{ __('semicolon', ['label' => __('user.subscriptions.form.membership')]) }} {{ $subscription->membership }}</p>
                                    @endif
                                    <p class="subscription-item-detail"><x-subscription-status :$subscription /></p>
                                    @if ($explanation = $subscription->status->explanation())
                                        <p>{{ $explanation }}</p>
                                    @endif
                                </div>
                                @if ($canPay && ($subscription->isPayable() || $subscription->isRenewable()))
                                    <div class="subscription-item-actions">
                                        <p class="subscription-item-price"><bdi>{{ $subscription->type->price() }}</bdi></p>
                                        <form method="post" action="{{ route('subscriptions.pay', [$journal, $subscription]) }}">
                                            @csrf
                                            <button class="button" type="submit">{{ $subscription->isPayable() ? __('payment.payNow') : __('payment.subscription.renew') }}</button>
                                        </form>
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if (! in_array($kind, $offered, true))
                    {{-- Nothing of this kind is sold any more. --}}
                @elseif (! $canPay)
                    <p><a class="link" href="{{ route('journal.about.subscriptions', $journal) }}">{{ __('user.subscriptions.viewSubscriptionTypes') }}</a></p>
                @elseif ($kind === 'institutional' || ($subscriptions->get($kind)?->first()->isReplaceable() ?? true))
                    <p><a class="link" href="{{ route('subscriptions.create', [$journal, $kind]) }}">{{ __('user.subscriptions.purchaseNewSubscription') }}</a></p>
                @endif
            </section>
        @endif
    @endforeach

    @if ($subscriptions->isEmpty() && $offered === [])
        <p>{{ __('about.subscriptions.none') }}</p>
    @endif
</x-layout.basic>
