{{-- What readers get in place of a file that they have to buy. --}}
<x-layout.basic :$head class="page_purchase">
    <x-slot:title><x-title :value="$publication->fullTitle()" :locale="$publication->title->bestLocale()" /></x-slot>
    <p>{{ __('payment.directSales.forSale', ['file' => $file->name]) }}</p>
    <form method="post" action="{{ $buyUrl }}">
        @csrf
        <button class="cmp_button" type="submit">{{ $label }}</button>
    </form>
    <div class="cmp_back_link"><a href="{{ $publication->url() }}">{{ __('common.back') }}</a></div>
</x-layout.basic>
