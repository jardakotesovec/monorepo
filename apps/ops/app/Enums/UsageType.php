<?php

namespace App\Enums;

use Pkp\Core\Enums\WorkView;

/** What a reader opened, stored in the assoc_type column of the usage statistics. */
enum UsageType: int
{
    case Homepage = 256;
    case Preprint = WorkView::Page->value;
    case Galley = WorkView::File->value;
    case SupplementaryFile = WorkView::FurtherFile->value;
}
