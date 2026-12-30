<x-layout.basic :$head class="page_article">
    <x-slot:title><x-title :value="$publication->fullTitle()" :locale="$publication->title->bestLocale()" /></x-slot>
    <x-locked :subscriptions-url="$subscriptionsUrl">
        @if ($decision->articlePrice)
            <x-buy-button :action="$buyUrl" :price="$decision->articlePrice">{{ __('manager.payment.options.purchaseArticleFee') }}</x-buy-button>
        @endif
        @if ($decision->issuePrice && $issue)
            <x-buy-button :action="$buyIssueUrl" :price="$decision->issuePrice">{{ __('manager.payment.options.purchaseIssueFee') }}</x-buy-button>
        @endif
    </x-locked>
    <div class="cmp_back_link"><a href="{{ $publication->url() }}">{{ __('article.return') }}</a></div>
</x-layout.basic>
