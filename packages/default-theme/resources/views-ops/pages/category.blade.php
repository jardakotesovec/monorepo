<x-layout :$head>
    <div class="page page_catalog_category">
        <x-breadcrumbs class="cmp_breadcrumbs_catalog" :current="$category->title" :parents="collect($parents)->mapWithKeys(fn ($parent) => [$parent->url() => $parent->title])->all()" />
        <h1><x-text :value="$category->title" /></h1>
        <div class="preprint_count">{{ __('catalog.browseTitles', ['numTitles' => $preprints->total()]) }}</div>
        <div @class(['about_section', 'has_image' => $thumbnail, 'has_description' => ! $category->description->isEmpty()])>
            @if ($thumbnail)
                <div class="cover"><img src="{{ $thumbnail['url'] }}" alt="{{ $thumbnail['altText'] }}"></div>
            @endif
            <div class="description"><x-html :value="$category->description" /></div>
        </div>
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
        <h2 class="title">{{ __('catalog.category.heading') }}</h2>
        @if ($preprints->isEmpty())
            <p>{{ __('catalog.category.noItems') }}</p>
        @else
            <ul class="cmp_preprint_list preprints">
                @foreach ($preprints as $preprint)
                    <li><x-preprint-summary :$preprint heading="h3" :show-galleys="false" /></li>
                @endforeach
            </ul>
            <x-page-links :paginator="$preprints" :$url />
        @endif
    </div>
</x-layout>
