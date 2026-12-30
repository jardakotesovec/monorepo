{{-- Asks for the payment that opens an article or an issue. --}}
@props([
    'action',
    /** @var Pkp\Core\Payments\Price */
    'price',
])
<form method="post" action="{{ $action }}">
    @csrf
    <button class="button" type="submit">{{ $slot }} {{-- in one line --}}{{ str_replace(' ', "\u{A0}", $price->inParentheses()) }}</button>
</form>
