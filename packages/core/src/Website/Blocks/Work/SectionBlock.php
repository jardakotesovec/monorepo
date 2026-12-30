<?php

namespace Pkp\Core\Website\Blocks\Work;

use Pkp\Core\Extensions\Contracts\WorkBlock;
use Pkp\Core\Queries\WorkPage;

/** The section of the journal. */
final readonly class SectionBlock implements WorkBlock
{
    public function key(): string
    {
        return 'metadata-blocks.section';
    }

    public function title(): string
    {
        return __('section.section');
    }

    public function view(): string
    {
        return 'components.metadata-blocks.section';
    }

    public function data(WorkPage $page): ?array
    {
        $section = $page->publication->section;

        return $section === null ? null : ['name' => $section->name()];
    }
}
