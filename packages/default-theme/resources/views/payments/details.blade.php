{{-- What a payment is for: the payment and the `name` of what is paid. With a `date` after it was made. --}}
@use('Pkp\Core\Localization\Dates')
<table class="cmp_table">
    <tr>
        <th>{{ __('plugins.paymethod.manual.purchase.title') }}</th>
        {{-- What was paid for can be gone. --}}
        <td>{{ $payment->payment_type->label() }} @if ($name !== '') (<x-title :value="$name" />) @endif</td>
    </tr>
    <tr>
        <th>{{ __('plugins.paymethod.manual.purchase.fee') }}</th>
        <td>{{ $payment->price()->amount }} ({{ $payment->price()->currency }})</td>
    </tr>
    @isset ($date)
        <tr>
            <th>{{ __('common.date') }}</th>
            <td>{{ Dates::long($date, $context) }}</td>
        </tr>
    @endisset
</table>
