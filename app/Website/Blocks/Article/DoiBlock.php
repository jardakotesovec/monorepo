<?php

namespace App\Website\Blocks\Article;

use App\Extensions\Contracts\ArticleBlock;
use App\Queries\ArticlePage;

/** The DOI, as an address. */
final readonly class DoiBlock implements ArticleBlock
{
    public function key(): string
    {
        return 'metadata-blocks.doi';
    }

    public function title(): string
    {
        return __('doi.readerDisplayName');
    }

    public function view(): string
    {
        return 'components.metadata-blocks.doi';
    }

    public function data(ArticlePage $article): ?array
    {
        return $article->doi === null ? null : ['url' => $article->doi->url()];
    }
}
