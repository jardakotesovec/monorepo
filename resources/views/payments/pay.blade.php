@use('App\Localization\Dates')
<x-layout.system :title="__('common.payment')">
    <div class="system-form">
        @include('payments.details')

        @if ($obstacle)
            <p>{{ $obstacle }}</p>
        @elseif ($payment->date_announced)
            <p>{{ __('payment.announcedOn', ['date' => Dates::long($payment->date_announced, $journal)]) }}</p>
        @endif

        @if ($instructions !== null)
            <div>
                <h2 class="system-form-legend">{{ $method->title() }}</h2>
                <div class="system-instructions" dir="auto"><x-html :value="$instructions" /></div>
            </div>
            @if ($payment->date_announced === null)
                <form method="post" action="{{ route('payment.announce', [$journal, $payment]) }}">
                    @csrf
                    <div class="system-form-buttons"><button class="system-button" type="submit">{{ __('payment.announce') }}</button></div>
                </form>
            @endif
        @elseif ($method !== null && $payment->date_announced === null)
            <form method="post" action="{{ route('payment.begin', [$journal, $payment]) }}">
                @csrf
                <p>{{ __('payment.continueWith', ['method' => $method->title()]) }}</p>
                <div class="system-form-buttons"><button class="system-button" type="submit">{{ __('payment.payNow') }}</button></div>
            </form>
        @endif

        <a class="system-button-link" href="{{ $url }}">{{ __('common.back') }}</a>
    </div>
</x-layout.system>
