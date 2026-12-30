<x-layout.system :title="$payment->isWaiver() ? __('payment.waived') : __('payment.paymentReceived')">
    <div class="system-form">
        @include('payments.details', ['date' => $payment->timestamp])
        <x-system.button :href="$url">{{ __('common.continue') }}</x-system.button>
    </div>
</x-layout.system>
