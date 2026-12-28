<x-layout :$head @class([
    'page-container', 'page-category', 'page-category-has-cover' => $image,
    $subcategories->isEmpty() ? 'page-container-sm' : 'page-category-has-subcategories',
])>
    <div class="page-category-header">
        <div class="page-category-header-content">
            @if ($parents !== [])
                <nav class="page-category-breadcrumb" aria-label="{{ __('navigation.breadcrumbLabel') }}">
                    @foreach ($parents as $parent)
                        <a class="page-category-breadcrumb-item tab-focus" href="{{ $parent->url() }}"><x-text :value="$parent->title" /></a>
                        @unless ($loop->last)
                            <span class="page-category-breadcrumb-separator" aria-hidden="true">/</span>
                        @endunless
                    @endforeach
                </nav>
            @endif
            <h1 class="page-category-title"><x-text :value="$category->title" /></h1>
            @if (! $category->description->isEmpty())
                <div class="page-category-description html-text"><x-html :value="$category->description" /></div>
            @endif
        </div>
        @if ($image)
            <div class="page-category-cover">
                <a class="page-category-cover-link" href="{{ $image['url'] }}">
                    <img src="{{ $image['url'] }}" alt="{{ $image['altText'] ?? __('plugins.themes.eidos.category.image', ['title' => $category->title]) }}">
                </a>
            </div>
        @endif
    </div>

    @if ($subcategories->isNotEmpty())
        <nav class="page-category-subcategories" aria-labelledby="page-category-subcategories">
            <h2 class="page-category-subcategories-title" id="page-category-subcategories">{{ __('catalog.category.subcategories') }}</h2>
            <ul class="page-category-subcategories-list">
                @foreach ($subcategories as $subcategory)
                    <li><a class="page-category-subcategories-link" href="{{ $subcategory->url() }}"><x-text :value="$subcategory->title" /></a></li>
                @endforeach
            </ul>
        </nav>
    @endif

    <section class="page-category-items" aria-labelledby="page-category-items">
        <h2 class="sr-only" id="page-category-items">{{ __('article.articles') }}</h2>
        @if ($articles->isEmpty())
            <div class="page-category-empty">
                <x-icons.category-empty />
                <div class="page-category-empty-text">{{ __('catalog.category.noItems') }}</div>
                <a class="page-category-empty-button" href="{{ $archiveUrl }}">{{ __('plugins.themes.eidos.category.browseFullArchive') }}</a>
            </div>
        @else
            <div class="page-category-items-showing">
                <x-icons.list />
                {{ __('plugins.themes.eidos.category.showing', ['start' => $articles->firstItem(), 'end' => $articles->lastItem(), 'total' => $articles->total()]) }}
            </div>
            <ul class="page-category-items-list">
                @foreach ($articles as $article)
                    <li><x-article-summary heading="h3" :$article :galleys="$galleys[$article->id]" /></li>
                @endforeach
            </ul>
            @if ($articles->hasPages())
                <div class="page-category-pagination-btm"><x-pagination :paginator="$articles" :$url /></div>
            @endif
        @endif
    </section>
</x-layout>
