<?php

namespace Pkp\Core\Extensions\Contracts;

use Pkp\Core\Queries\WorkPage;

/** Something about a work (an article, a book, a preprint), highlighted above its text or in the column next to it. */
interface WorkBlock extends Block
{
    /** @return array<string, mixed>|null the variables of the view, or null if there is nothing to show */
    public function data(WorkPage $page): ?array;
}
