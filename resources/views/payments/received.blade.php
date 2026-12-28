<x-layout.system :title="$payment->isWaiver() ? __('payment.waived') : __('payment.paymentReceived')">
    <div class="system-form">
        @include('payments.details', ['date' => $payment->timestamp])
        <a class="system-button" href="{{ $url }}">{{ __('common.continue') }}</a>
    </div>
</x-layout.system>
