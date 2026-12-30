{{--
A full text. A padlock shows that the reader has to pay or sign in first; the page behind the link tells how.

    <x-galley-link :galley="$link" :of="$article->fullTitle()" />
--}}
@props([
    /** @var App\Website\GalleyLink */
    'galley',
    /** Title of the article or issue, for those who hear the link */
    'of' => null,
    /** Instead of the name of the galley */
    'label' => null,
])

<a
    href="{{ $galley->url }}"
    {{ $attributes->class('galley-link') }}
    @if ($of) aria-label="{{ trim(__('submission.representationOfTitle', ['representation' => $galley->label, 'title' => Pkp\Core\Support\Html::text($of)]).' '.($galley->access->granted ? '' : ($galley->price() ?? __('site.noAccess')))) }}" @endif
>
    <x-dynamic-component :component="'icons.galley-'.($galley->access->granted ? $galley->icon : 'locked')" />
    <span class="galley-link-name">
        {{ $label ?? $galley->label }}
        @if ($galley->price())
            <span class="galley-link-cost">{{ $galley->price() }}</span>
        @endif
    </span>
</a>
