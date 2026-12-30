<?php

namespace Pkp\Core\Website\Blocks\Work;

use Pkp\Core\Extensions\Contracts\WorkBlock;
use Pkp\Core\Queries\WorkPage;

/** Which version this is, and the way to the others. */
final readonly class VersionBlock implements WorkBlock
{
    public function key(): string
    {
        return 'metadata-blocks.version';
    }

    public function title(): string
    {
        return __('submission.versions');
    }

    public function view(): string
    {
        return 'components.metadata-blocks.version';
    }

    public function data(WorkPage $page): array
    {
        return ['publication' => $page->publication, 'versions' => $page->versions];
    }
}
