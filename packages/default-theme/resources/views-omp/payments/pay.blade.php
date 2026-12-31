{{-- What a reader has to pay for a file, and how. As that of a journal, but with the look that it had in a press. --}}
@use('Pkp\Core\Localization\Dates')
@use('Pkp\Core\Website\Head')
@php
    $title = $method?->title() ?? __('common.payment');
    $canGoOn = $method !== null && $payment->date_announced === null;
@endphp

<x-layout.basic :head="Head::page($title)->noIndex()" :$title class="page_payment" is-secret>
    @if ($obstacle)
        <p>{{ $obstacle }}</p>
    @elseif ($payment->date_announced)
        <p>{{ __('payment.announcedOn', ['date' => Dates::long($payment->date_announced, $context)]) }}</p>
    @endif

    @if ($instructions !== null)
        <p><x-html :value="nl2br($instructions)" /></p>
    @endif

    <table class="data">
        <tr>
            <th class="label">{{ __('plugins.paymethod.manual.purchase.title') }}</th>
            {{-- The file can be gone. --}}
            <td class="value">{{ $payment->payment_type->label() }} @if ($name !== '') (<x-title :value="$name" />) @endif</td>
        </tr>
        <tr>
            <th class="label">{{ __('plugins.paymethod.manual.purchase.fee') }}</th>
            <td class="value">{{ $payment->price()->amount }} ({{ $payment->price()->currency }})</td>
        </tr>
    </table>

    @if ($canGoOn)
        <form method="post" action="{{ route($instructions === null ? 'payment.begin' : 'payment.announce', [$context, $payment]) }}">
            @csrf
            <p><button class="cmp_button" type="submit">{{ __($instructions === null ? 'payment.payNow' : 'plugins.paymethod.manual.sendNotificationOfPayment') }}</button></p>
        </form>
    @else
        <div class="cmp_back_link"><a href="{{ $url }}">{{ __('common.back') }}</a></div>
    @endif
</x-layout.basic>
