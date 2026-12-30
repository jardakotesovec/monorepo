<x-layout.basic :$head :title="__('about.subscriptions')" class="page-subscriptions">
    <x-subscription-contact :$context />

    @foreach (['individual' => 'subscriptions.individualDescription', 'institutional' => 'subscriptions.institutionalDescription'] as $kind => $description)
        @if ($types->has($kind))
            <section class="page-subscriptions-kind" aria-labelledby="{{ $kind }}">
                <h2 class="page-subscriptions-title" id="{{ $kind }}">{{ __("about.subscriptions.$kind") }}</h2>
                <p>{{ __($description) }}</p>
                <ul class="plain-list subscription-list">
                    @foreach ($types[$kind] as $type)
                        <li class="subscription-item">
                            <div class="subscription-item-text">
                                <h3 class="subscription-item-title"><x-text :value="$type->name" /></h3>
                                <p class="subscription-item-detail">{{ $type->format->label() }} · {{ $type->durationText() }}</p>
                                @if (! $type->description->isEmpty())
                                    <div class="html-text"><x-html :value="$type->description" /></div>
                                @endif
                            </div>
                            <div class="subscription-item-actions">
                                <p class="subscription-item-price"><bdi>{{ $type->price() }}</bdi></p>
                                @if ($canBuy)
                                    <a class="button" href="{{ route('subscriptions.create', [$context, $kind, 'type' => $type->id]) }}" aria-label="{{ __('payment.subscription.purchase') }}: {{ $type->name }}">{{ __('payment.subscription.purchase') }}</a>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    @endforeach

    @if ($types->isEmpty())
        <p>{{ __('about.subscriptions.none') }}</p>
    @endif

    @if ($articlePrice || $issuePrice)
        <section class="page-subscriptions-kind" aria-labelledby="single">
            <h2 class="page-subscriptions-title" id="single">{{ __('about.subscriptions.single') }}</h2>
            <p>{{ __('about.subscriptions.single.description') }}</p>
            <ul class="plain-list subscription-list">
                @foreach (['manager.payment.options.purchaseArticleFee' => $articlePrice, 'manager.payment.options.purchaseIssueFee' => $issuePrice] as $name => $price)
                    @if ($price)
                        <li class="subscription-item">
                            <h3 class="subscription-item-title">{{ __($name) }}</h3>
                            <p class="subscription-item-price"><bdi>{{ $price }}</bdi></p>
                        </li>
                    @endif
                @endforeach
            </ul>
        </section>
    @endif

    @auth
        <p><a class="link" href="{{ route('subscriptions.index', $context) }}">{{ __('user.subscriptions.mySubscriptions') }}</a></p>
    @endauth
</x-layout.basic>
