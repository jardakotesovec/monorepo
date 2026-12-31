{{--
A full text. Its look shows that the reader has to subscribe or pay first; the page behind the link tells how. Where signing in is
enough, the link looks like any other and leads to the login.

    <x-galley-link :galley="$link" />
--}}
@props([
    /** @var App\Website\GalleyLink */
    'galley',
    /** Data sets and the like look less important, and the price stands at the article itself */
    'supplementary' => false,
])

<a href="{{ $galley->url }}" {{ $attributes->class([$supplementary ? 'obj_galley_link_supplementary' : 'obj_galley_link', $galley->icon === 'pdf' ? 'pdf' : 'file', 'restricted' => $galley->access->needsSubscription]) }}>
    @if ($galley->access->needsSubscription)
        <span class="pkp_screen_reader">{{ __($galley->isForSale() ? 'reader.subscriptionOrFeeAccess' : 'reader.subscriptionAccess') }}</span>
    @endif
    {{ $galley->label }}
    @if ($galley->isForSale() && ! $supplementary)
        <span class="purchase_cost">{{ $galley->price() }}</span>
    @endif
</a>
