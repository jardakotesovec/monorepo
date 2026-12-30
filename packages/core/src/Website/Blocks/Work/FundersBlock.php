<?php

namespace Pkp\Core\Website\Blocks\Work;

use Pkp\Core\Extensions\Contracts\WorkBlock;
use Pkp\Core\Queries\WorkPage;

/** Who paid for the research, with the grants. */
final readonly class FundersBlock implements WorkBlock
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

    public function data(WorkPage $page): ?array
    {
        $funders = $page->submission->funders;

        return $funders->isEmpty() ? null : ['funders' => $funders];
    }
}
