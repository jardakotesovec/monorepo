<?php

namespace App\Website\Blocks\Article;

use App\Extensions\Contracts\ArticleBlock;
use App\Queries\ArticlePage;

/** Which version this is, and the way to the others. */
final readonly class VersionBlock implements ArticleBlock
{
    public function key(): string
    {
        return 'metadata-blocks.version';
    }

    public function title(): string
    {
        return __('submission.versions');
    }

    public function view(): string
    {
        return 'components.metadata-blocks.version';
    }

    public function data(ArticlePage $article): array
    {
        return ['publication' => $article->publication, 'versions' => $article->versions];
    }
}
