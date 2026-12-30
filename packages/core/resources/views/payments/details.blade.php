{{-- What a payment is for: the payment and the `name` of what is paid. With a `date` after it was made. --}}
@use('Pkp\Core\Localization\Dates')
<dl class="system-details">
    <dt>{{ $payment->payment_type->label() }}</dt>
    <dd><bdi><x-title :value="$name" /></bdi></dd>
    <dt>{{ __('manager.payment.amount') }}</dt>
    <dd class="system-details-strong"><bdi>{{ $payment->price() }}</bdi></dd>
    @isset ($date)
        <dt>{{ __('common.date') }}</dt>
        <dd>{{ Dates::long($date, $context) }}</dd>
    @endisset
</dl>
