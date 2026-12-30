<?php

namespace Pkp\Core\Website\Blocks\Work;

use Pkp\Core\Extensions\Contracts\WorkBlock;
use Pkp\Core\Queries\WorkPage;

/** The DOI, as an address. */
final readonly class DoiBlock implements WorkBlock
{
    public function key(): string
    {
        return 'metadata-blocks.doi';
    }

    public function title(): string
    {
        return __('doi.readerDisplayName');
    }

    public function view(): string
    {
        return 'components.metadata-blocks.doi';
    }

    public function data(WorkPage $page): ?array
    {
        return $page->doi === null ? null : ['url' => $page->doi->url()];
    }
}
