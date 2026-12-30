{{-- What the pages of a series and of a category have in common: picture and description, new releases, and all books in pages. --}}
@props(['title', 'cover', 'description', 'books', 'covers', 'featured', 'newReleases', 'newReleaseCovers', 'url'])

<div class="monograph_count">{{ __('catalog.browseTitles', ['numTitles' => $books->total()]) }}</div>
<div @class(['about_section', 'has_image' => $cover, 'has_description' => $description !== null && ! $description->isEmpty()])>
    @if ($cover)
        <div class="cover"><img src="{{ $cover['url'] }}" alt="{{ $title }}"></div>
    @endif
    <div class="description"><x-html :value="$description" /></div>
    {{ $slot }}
</div>
{{ $between ?? '' }}
@if ($books->isEmpty())
    <h2>{{ __('catalog.category.heading') }}</h2>
    <p>{{ __('catalog.noTitles') }}</p>
@else
    @if ($newReleases->isNotEmpty())
        <x-book-list :title="__('catalog.newReleases')" :books="$newReleases" :covers="$newReleaseCovers" />
    @endif
    <x-book-list :title="__('catalog.category.heading')" :$books :$covers :$featured />
    <x-pagination :paginator="$books" :$url />
@endif
