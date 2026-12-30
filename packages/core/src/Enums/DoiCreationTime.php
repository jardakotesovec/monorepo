<?php

namespace Pkp\Core\Enums;

/** When things get their DOI by themselves. The values are those of the setting `doiCreationTime`. */
enum DoiCreationTime: string
{
    /** As soon as the thing exists; for a submission: when it is handed in. */
    case Immediately = 'immediateCreationTime';
    case Copyediting = 'copyEditCreationTime';
    case Publication = 'publicationCreationTime';
    case Never = 'neverCreationTime';
}
