@use('Pkp\Core\Localization\Dates')
@use('Pkp\Core\Website\Head')
@php
    $title = $method?->title() ?? __('common.payment');
    $canGoOn = $method !== null && $payment->date_announced === null;
@endphp

<x-layout :head="Head::page($title)->noIndex()" is-secret>
    <div class="page page_payment_form">
        <h1 class="page_title">{{ $title }}</h1>
        @include('payments.details')

        @if ($obstacle)
            <p>{{ $obstacle }}</p>
        @elseif ($payment->date_announced)
            <p>{{ __('payment.announcedOn', ['date' => Dates::long($payment->date_announced, $context)]) }}</p>
        @endif

        @if ($instructions !== null)
            <p><x-html :value="nl2br($instructions)" /></p>
        @endif

        @if ($canGoOn)
            <form method="post" action="{{ route($instructions === null ? 'payment.begin' : 'payment.announce', [$context, $payment]) }}">
                @csrf
                <p><button class="cmp_button" type="submit">{{ __($instructions === null ? 'payment.payNow' : 'plugins.paymethod.manual.sendNotificationOfPayment') }}</button></p>
            </form>
        @else
            <div class="cmp_back_link"><a href="{{ $url }}">{{ __('common.back') }}</a></div>
        @endif
    </div>
</x-layout>
