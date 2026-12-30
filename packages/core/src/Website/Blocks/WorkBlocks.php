<?php

namespace Pkp\Core\Website\Blocks;

use Pkp\Core\Extensions\Contracts\WorkBlock;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Queries\WorkPage;

/** What a theme can show about a work, in the order and place that its options say. */
final readonly class WorkBlocks
{
    public function __construct(private Extensions $extensions, private Blocks $blocks) {}

    /** @return array<string, string> titles by key */
    public function choices(): array
    {
        return $this->blocks->titles($this->extensions->all(WorkBlock::class));
    }

    /**
     * @param  list<string>  $keys
     * @return list<ShownBlock>
     */
    public function of(array $keys, WorkPage $page): array
    {
        return $this->blocks->show($this->extensions->all(WorkBlock::class), $keys, fn (WorkBlock $block) => $block->data($page));
    }
}
