@php
    $description = $theme->text('latest_articles_description', ['url' => e($browseUrl)]);
    $count = count($groups) > 4 ? 'many' : count($groups);
@endphp
<x-homepage-block name="latest-articles-by-category">
    <div class="homepage-block-latest-articles-by-category-header">
        <h2 class="homepage-block-latest-articles-by-category-title">{{ $theme->text('latest_articles_title') }}</h2>
        @if ($description !== '')
            <div class="homepage-block-latest-articles-by-category-desc"><x-html :value="$description" /></div>
        @endif
    </div>
    <ul class="homepage-block-latest-articles-by-category-list homepage-block-latest-articles-by-category-list-{{ $count }}">
        @foreach ($groups as ['category' => $category, 'articles' => $articles])
            <li class="homepage-block-latest-articles-by-category-list-item">
                <h3 class="homepage-block-latest-articles-by-category-list-item-title"><x-text :value="$category->title" /></h3>
                @if ($articles->isEmpty())
                    <p class="homepage-block-latest-articles-by-category-empty">{{ __('catalog.category.noItems') }}</p>
                @else
                    <ul class="homepage-block-latest-articles-by-category-articles">
                        @foreach ($articles as $article)
                            <li class="homepage-block-latest-articles-by-category-article">
                                <a class="homepage-block-latest-articles-by-category-article-link" href="{{ $article->url() }}">
                                    <h4 class="homepage-block-latest-articles-by-category-article-title"><x-title :value="$article->fullTitle()" :locale="$article->title->bestLocale()" /></h4>
                                    <x-date :value="$article->date_published" class="homepage-block-latest-articles-by-category-article-date" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
                <div class="homepage-block-latest-articles-by-category-list-item-actions">
                    <x-arrow-link :href="$category->url()" :aria-label="__('submissions.published.viewAllIn', ['name' => $category->title])">
                        {{ __('submissions.browseByCategory.viewCategory') }}
                    </x-arrow-link>
                </div>
            </li>
        @endforeach
    </ul>
</x-homepage-block>
