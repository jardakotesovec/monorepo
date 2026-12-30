<x-layout.basic :$head :title="$issue->identification()" class="page_issue">
    <x-locked :subscriptions-url="$subscriptionsUrl">
        @if ($decision->issuePrice)
            <x-buy-button :action="$buyUrl" :price="$decision->issuePrice">{{ __('manager.payment.options.purchaseIssueFee') }}</x-buy-button>
        @endif
    </x-locked>
    <div class="cmp_back_link"><a href="{{ $issue->url() }}">{{ __('issue.return') }}</a></div>
</x-layout.basic>
