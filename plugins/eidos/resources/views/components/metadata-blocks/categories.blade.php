@props(['heading', 'categories'])

<x-metadata-blocks.default slug="categories" :$heading :title="__('category.category')">
    @foreach ($categories as $category)
        <a class="link" href="{{ $category->url() }}"><x-text :value="$category->title" /></a>@if (! $loop->last){{ __('common.commaListSeparator') }}@endif
    @endforeach
</x-metadata-blocks.default>
