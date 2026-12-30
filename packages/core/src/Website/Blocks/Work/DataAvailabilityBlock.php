<?php

namespace Pkp\Core\Website\Blocks\Work;

use Pkp\Core\Extensions\Contracts\WorkBlock;
use Pkp\Core\Queries\WorkPage;

/** Where the data of the research can be found. */
final readonly class DataAvailabilityBlock implements WorkBlock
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

    public function data(WorkPage $page): ?array
    {
        $statement = $page->publication->data_availability;

        return $statement->isEmpty() ? null : ['statement' => $statement];
    }
}
