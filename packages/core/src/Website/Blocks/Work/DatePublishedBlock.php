<?php

namespace Pkp\Core\Website\Blocks\Work;

use Pkp\Core\Enums\VersionStage;
use Pkp\Core\Extensions\Contracts\WorkBlock;
use Pkp\Core\Queries\WorkPage;

/** When this version came out. */
final readonly class DatePublishedBlock implements WorkBlock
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

    public function data(WorkPage $page): ?array
    {
        $publication = $page->publication;

        // A preview can have a date already, but it did not come out yet.
        return $publication->date_published === null || ! $publication->isPublished() ? null : [
            'date' => $publication->date_published,
            'first' => $page->firstPublished ?? $publication->date_published,
            // An earlier stage is put online, but it is not what will be cited as the publication.
            'isPosted' => $publication->version_stage !== null && $publication->version_stage !== VersionStage::VersionOfRecord,
        ];
    }
}
