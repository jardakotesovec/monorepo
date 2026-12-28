<?php

namespace App\Website\Blocks\Article;

use App\Extensions\Contracts\ArticleBlock;
use App\Queries\ArticlePage;

/** Its pages in the issue. */
final readonly class PagesBlock implements ArticleBlock
{
    public function key(): string
    {
        return 'metadata-blocks.pages';
    }

    public function title(): string
    {
        return __('editor.issues.pages');
    }

    public function view(): string
    {
        return 'components.metadata-blocks.pages';
    }

    public function data(ArticlePage $article): ?array
    {
        return blank($article->publication->pages) ? null : ['pages' => $article->publication->pages];
    }
}
