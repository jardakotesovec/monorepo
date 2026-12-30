<x-layout.basic :$head>
    <x-slot:title><x-title :value="$publication->fullTitle()" :locale="$publication->title->bestLocale()" /></x-slot>
    <x-locked :subscriptions-url="$subscriptionsUrl">
        {{ $decision->articlePrice || $decision->issuePrice ? __('plugins.themes.eidos.article.lockedWithPrice') : __('plugins.themes.eidos.article.locked') }}
        <x-slot:actions>
            @if ($decision->articlePrice)
                <x-buy-button :action="$buyUrl" :price="$decision->articlePrice">{{ __('manager.payment.options.purchaseArticleFee') }}</x-buy-button>
            @endif
            @if ($decision->issuePrice && $issue)
                <x-buy-button :action="$buyIssueUrl" :price="$decision->issuePrice">{{ __('manager.payment.options.purchaseIssueFee') }}</x-buy-button>
            @endif
        </x-slot>
    </x-locked>
    <p class="page-back"><a class="link" href="{{ $publication->url() }}">{{ __('article.return') }}</a></p>
</x-layout.basic>
