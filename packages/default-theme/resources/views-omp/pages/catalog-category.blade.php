<x-layout :$head>
    <div class="page page_catalog_category">
        <x-breadcrumbs class="cmp_breadcrumbs_catalog" :current="$title" :parents="collect($parents)->mapWithKeys(fn ($parent) => [$parent->url() => $parent->title])->all()" />
        <h1>{{ $title }}</h1>
        <x-catalog-section :$title :$cover :$description :$books :$covers :$featured :$newReleases :$newReleaseCovers :$url>
            <x-slot:between>
                @if ($subcategories->isNotEmpty())
                    <nav class="subcategories" aria-labelledby="subcategories">
                        <h2 id="subcategories">{{ __('catalog.category.subcategories') }}</h2>
                        <ul>
                            @foreach ($subcategories as $subcategory)
                                <li><a href="{{ $subcategory->url() }}"><x-text :value="$subcategory->title" /></a></li>
                            @endforeach
                        </ul>
                    </nav>
                @endif
            </x-slot>
        </x-catalog-section>
    </div>
</x-layout>
