<section class="categoryHeader">
    <section class="categoryHeader_categories">
        <ul class="categories_listing">
            @foreach ($categories as $category)
                <li class="category_{{ $category->path }}"><a href="{{ $category->url() }}"><x-text :value="$category->title" /></a></li>
            @endforeach
        </ul>
    </section>
</section>
