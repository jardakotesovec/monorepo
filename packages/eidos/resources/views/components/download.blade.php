{{--
The full texts of an article: one button if there is one, else a list below the button.
The links come from App\Website\GalleyLinks. In the slot can be more entries, as <li>.
--}}
@props([
    /** @var list<App\Website\GalleyLink> */
    'galleys',
    'of' => null,
])

@if (count($galleys) === 1 && $slot->isEmpty())
    <x-galley-link :galley="$galleys[0]" :$of :label="__('common.download')" {{ $attributes->class('article-download-button') }} />
@elseif ($galleys !== [] || $slot->isNotEmpty())
    <x-dropdown trigger-class="article-download-button" {{ $attributes->class('article-download') }}>
        <x-slot:trigger>
            <x-icons.download />
            <span class="article-download-button-text">{{ __('common.download') }}</span>
        </x-slot>
        <ul class="article-download-downloads">
            @foreach (collect($galleys)->sortBy('isSupplementary') as $galley)
                <li><x-galley-link :$galley :$of /></li>
            @endforeach
            {{ $slot }}
        </ul>
    </x-dropdown>
@endif
