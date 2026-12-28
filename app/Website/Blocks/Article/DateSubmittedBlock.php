<?php

namespace App\Website\Blocks\Article;

use App\Extensions\Contracts\ArticleBlock;
use App\Queries\ArticlePage;

/** When the authors handed it in. */
final readonly class DateSubmittedBlock implements ArticleBlock
{
    public function key(): string
    {
        return 'metadata-blocks.date-submitted';
    }

    public function title(): string
    {
        return __('common.dateSubmitted');
    }

    public function view(): string
    {
        return 'components.metadata-blocks.date-submitted';
    }

    public function data(ArticlePage $article): ?array
    {
        $date = $article->submission->date_submitted;

        return $date === null ? null : ['date' => $date];
    }
}
