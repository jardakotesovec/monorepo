<?php

namespace App\Website\Blocks\Article;

use App\Extensions\Contracts\ArticleBlock;
use App\Queries\ArticlePage;

/** Where the data of the research can be found. */
final readonly class DataAvailabilityBlock implements ArticleBlock
{
    public function key(): string
    {
        return 'metadata-blocks.data-availability';
    }

    public function title(): string
    {
        return __('submission.dataAvailability');
    }

    public function view(): string
    {
        return 'components.metadata-blocks.data-availability';
    }

    public function data(ArticlePage $article): ?array
    {
        $statement = $article->publication->data_availability;

        return $statement->isEmpty() ? null : ['statement' => $statement];
    }
}
