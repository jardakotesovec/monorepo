<?php

namespace Pkp\Core\Website\Blocks\Work;

use Pkp\Core\Extensions\Contracts\WorkBlock;
use Pkp\Core\Queries\WorkPage;

/** When the authors handed it in. */
final readonly class DateSubmittedBlock implements WorkBlock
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

    public function data(WorkPage $page): ?array
    {
        $date = $page->submission->date_submitted;

        return $date === null ? null : ['date' => $date];
    }
}
