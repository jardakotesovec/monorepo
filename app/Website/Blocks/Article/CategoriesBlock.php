<?php

namespace App\Website\Blocks\Article;

use App\Extensions\Contracts\ArticleBlock;
use App\Queries\ArticlePage;

/** The categories of the journal that the article is in. */
final readonly class CategoriesBlock implements ArticleBlock
{
    public function key(): string
    {
        return 'metadata-blocks.categories';
    }

    public function title(): string
    {
        return __('category.category');
    }

    public function view(): string
    {
        return 'components.metadata-blocks.categories';
    }

    public function data(ArticlePage $article): ?array
    {
        $categories = $article->publication->categories;

        return $categories->isEmpty() ? null : [
            'categories' => $categories->each->setRelation('journal', $article->submission->journal),
        ];
    }
}
