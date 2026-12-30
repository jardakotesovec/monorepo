{{--
A full text. Its look shows that the reader has to pay or sign in first; the page behind the link tells how.

    <x-galley-link :galley="$link" />
--}}
@props([
    /** @var App\Website\GalleyLink */
    'galley',
    /** Data sets and the like look less important, and the price stands at the article itself */
    'supplementary' => false,
])

<a href="{{ $galley->url }}" {{ $attributes->class([$supplementary ? 'obj_galley_link_supplementary' : 'obj_galley_link', $galley->icon === 'pdf' ? 'pdf' : 'file', 'restricted' => ! $galley->access->granted]) }}>
    @unless ($galley->access->granted)
        <span class="pkp_screen_reader">{{ __($galley->isForSale() ? 'reader.subscriptionOrFeeAccess' : 'reader.subscriptionAccess') }}</span>
    @endunless
    {{ $galley->label }}
    @if ($galley->isForSale() && ! $supplementary)
        <span class="purchase_cost">{{ $galley->price() }}</span>
    @endif
</a>
