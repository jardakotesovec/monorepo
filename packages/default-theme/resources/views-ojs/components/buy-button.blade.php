{{-- Asks for the payment that opens an article or an issue. --}}
@props([
    'action',
    /** @var Pkp\Core\Payments\Price */
    'price',
])

<form method="post" action="{{ $action }}">
    @csrf
    <button class="cmp_button" type="submit">{{ $slot }} {{ $price->inParentheses() }}</button>
</form>
