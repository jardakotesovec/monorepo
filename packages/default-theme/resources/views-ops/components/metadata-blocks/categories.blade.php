@use('Pkp\Core\Localization\Languages')
@props(['heading', 'categories'])
@php($alphabet = Languages::alphabet())

<section class="sub_item">
    <{{ $heading }} class="label">{{ __('category.category') }}</{{ $heading }}>
    <ul class="value">
        @foreach ($categories->sort(fn ($a, $b) => $alphabet->compare((string) $a->title, (string) $b->title)) as $category)
            <li class="category_{{ $category->path }}">
                <a href="{{ $category->url() }}">{{ $category->parent === null ? '' : $category->parent->title.' > ' }}{{ $category->title }}</a>
            </li>
        @endforeach
    </ul>
</section>
