<?php

namespace Pkp\Core\Website\Blocks\Work;

use Pkp\Core\Extensions\Contracts\WorkBlock;
use Pkp\Core\Queries\WorkPage;

/** Who paid for the research, in the words of the authors. */
final readonly class FundingStatementBlock implements WorkBlock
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

    public function data(WorkPage $page): ?array
    {
        $statement = $page->publication->funding_statement;

        return $statement->isEmpty() ? null : ['statement' => $statement];
    }
}
