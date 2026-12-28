<?php

namespace App\Website\Blocks\Article;

use App\Enums\VersionStage;
use App\Extensions\Contracts\ArticleBlock;
use App\Queries\ArticlePage;

/** When this version came out. */
final readonly class DatePublishedBlock implements ArticleBlock
{
    public function key(): string
    {
        return 'metadata-blocks.date-published';
    }

    public function title(): string
    {
        return __('submissions.published');
    }

    public function view(): string
    {
        return 'components.metadata-blocks.date-published';
    }

    public function data(ArticlePage $article): ?array
    {
        $publication = $article->publication;

        // A preview can have a date already, but it did not come out yet.
        return $publication->date_published === null || ! $publication->isPublished() ? null : [
            'date' => $publication->date_published,
            // An earlier stage is put online, but it is not what will be cited as the publication.
            'isPosted' => $publication->version_stage !== null && $publication->version_stage !== VersionStage::VersionOfRecord,
        ];
    }
}
