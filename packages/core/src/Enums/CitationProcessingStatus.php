<?php

namespace Pkp\Core\Enums;

/** How far the lookup of a reference in external services has come. */
enum CitationProcessingStatus: int
{
    case Queued = -2;
    case Failed = -1;
    case NotProcessed = 0;
    case IdentifiersExtracted = 1;
    case Crossref = 2;
    case OpenAlex = 3;
    case Orcid = 4;
    case Processed = 5;
}
