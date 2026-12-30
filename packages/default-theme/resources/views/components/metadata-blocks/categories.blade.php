@use('Pkp\Core\Localization\Languages')
@props(['heading', 'categories'])

{{-- By their titles, then those without one in this language, in the order in which they were made. --}}
@php($alphabet = Languages::alphabet())
@php($sorted = $categories->sortBy(function ($category) use ($alphabet) {
    $title = $category->title->in(app()->getLocale());

    return [blank($title), $alphabet->getSortKey((string) $title), $category->id];
}))

<x-metadata-blocks.part :$heading :title="__('category.category')">
    <ul class="categories">
        @foreach ($sorted as $category)
            <li><a href="{{ $category->url() }}"><x-text :value="$category->title" /></a></li>
        @endforeach
    </ul>
</x-metadata-blocks.part>
