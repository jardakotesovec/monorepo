<?php

namespace App\Website\Blocks\Article;

use App\Extensions\Contracts\ArticleBlock;
use App\Queries\ArticlePage;

/** Who paid for the research, with the grants. */
final readonly class FundersBlock implements ArticleBlock
{
    public function key(): string
    {
        return 'metadata-blocks.funders';
    }

    public function title(): string
    {
        return __('submission.funders');
    }

    public function view(): string
    {
        return 'components.metadata-blocks.funders';
    }

    public function data(ArticlePage $article): ?array
    {
        $funders = $article->submission->funders;

        return $funders->isEmpty() ? null : ['funders' => $funders];
    }
}
