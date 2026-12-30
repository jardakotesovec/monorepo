<?php

namespace App\Enums;

use Pkp\Core\Enums\WorkView;

/** What a reader opened, stored in the assoc_type column of the usage statistics. */
enum UsageType: int
{
    case Homepage = 256;
    case IssueContents = 259;
    case IssueGalley = 261;
    case Abstract = WorkView::Page->value;
    case Galley = WorkView::File->value;
    /** A supplementary file. It counts as a view of the article, but not as a request in COUNTER reports. */
    case SupplementaryFile = WorkView::FurtherFile->value;
    case Jats = WorkView::Jats->value;
}
