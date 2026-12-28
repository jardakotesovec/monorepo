<?php

namespace App\Website\Blocks\Article;

use App\Extensions\Contracts\ArticleBlock;
use App\Queries\ArticlePage;

/** Its number, in journals without pages. */
final readonly class ArticleNumberBlock implements ArticleBlock
{
    public function key(): string
    {
        return 'metadata-blocks.article-number';
    }

    public function title(): string
    {
        return __('submission.articleNumber');
    }

    public function view(): string
    {
        return 'components.metadata-blocks.article-number';
    }

    public function data(ArticlePage $article): ?array
    {
        return blank($article->publication->article_number) ? null : ['number' => $article->publication->article_number];
    }
}
