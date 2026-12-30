<?php

namespace App\Enums;

use Pkp\Core\Enums\WorkView;

/** What a reader opened, stored in the assoc_type column of the usage statistics. */
enum UsageType: int
{
    /** The home page of the press or a page of its catalog. */
    case Homepage = 512;
    case Series = 530;
    case Book = WorkView::Page->value;
    case Chapter = 532;
    case File = WorkView::File->value;
    case FurtherFile = WorkView::FurtherFile->value;
}
