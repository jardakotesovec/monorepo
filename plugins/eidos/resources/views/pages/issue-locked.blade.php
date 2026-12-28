<x-layout.basic :$head :title="$issue->identification()">
    <x-locked :subscriptions-url="$subscriptionsUrl">
        {{ $decision->issuePrice ? __('plugins.themes.eidos.issue.lockedWithPrice') : __('plugins.themes.eidos.issue.locked') }}
        @if ($decision->issuePrice)
            <x-slot:actions>
                <x-buy-button :action="$buyUrl" :price="$decision->issuePrice">{{ __('manager.payment.options.purchaseIssueFee') }}</x-buy-button>
            </x-slot>
        @endif
    </x-locked>
    <p class="page-back"><a class="link" href="{{ $issue->url() }}">{{ __('issue.return') }}</a></p>
</x-layout.basic>
