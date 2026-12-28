@props([
    /** Lists of categories by the id of their parent, 0 for those at the top */
    'categories',
    'parent',
    /** Path of the category that the page shows */
    'current' => null,
])

<ul>
    @foreach ($categories[$parent] as $category)
        <li @class(["category_$category->id", 'is_sub' => $category->parent_id !== null, 'current' => $current === $category->path])>
            <a href="{{ $category->url() }}" @if ($current === $category->path) aria-current="page" @endif><x-text :value="$category->title" /></a>
            @if (isset($categories[$category->id]))
                <x-sidebar.categories :$categories :$current :parent="$category->id" />
            @endif
        </li>
    @endforeach
</ul>
