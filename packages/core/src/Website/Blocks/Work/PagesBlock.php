<?php

namespace Pkp\Core\Website\Blocks\Work;

use Pkp\Core\Extensions\Contracts\WorkBlock;
use Pkp\Core\Queries\WorkPage;

/** Its pages in the issue. */
final readonly class PagesBlock implements WorkBlock
{
    public function key(): string
    {
        return 'metadata-blocks.pages';
    }

    public function title(): string
    {
        return __('editor.issues.pages');
    }

    public function view(): string
    {
        return 'components.metadata-blocks.pages';
    }

    public function data(WorkPage $page): ?array
    {
        return blank($page->publication->pages) ? null : ['pages' => $page->publication->pages];
    }
}
