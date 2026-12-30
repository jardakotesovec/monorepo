<?php

namespace App\Website\Blocks\Article;

use Pkp\Core\Extensions\Contracts\WorkBlock;
use Pkp\Core\Queries\WorkPage;

/** Its number, in journals without pages. */
final readonly class ArticleNumberBlock implements WorkBlock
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

    public function data(WorkPage $article): ?array
    {
        return blank($article->publication->article_number) ? null : ['number' => $article->publication->article_number];
    }
}
