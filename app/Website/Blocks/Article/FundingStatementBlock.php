<?php

namespace App\Website\Blocks\Article;

use App\Extensions\Contracts\ArticleBlock;
use App\Queries\ArticlePage;

/** Who paid for the research, in the words of the authors. */
final readonly class FundingStatementBlock implements ArticleBlock
{
    public function key(): string
    {
        return 'metadata-blocks.funding-statement';
    }

    public function title(): string
    {
        return __('submission.fundingStatement');
    }

    public function view(): string
    {
        return 'components.metadata-blocks.funding-statement';
    }

    public function data(ArticlePage $article): ?array
    {
        $statement = $article->publication->funding_statement;

        return $statement->isEmpty() ? null : ['statement' => $statement];
    }
}
