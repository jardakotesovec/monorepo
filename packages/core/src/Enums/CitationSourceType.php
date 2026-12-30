<?php

namespace Pkp\Core\Enums;

/** Where a reference appeared, in the terms of OpenAlex. */
enum CitationSourceType: string
{
    case BookSeries = 'book series';
    case Conference = 'conference';
    case EbookPlatform = 'ebook platform';
    case Journal = 'journal';
    case Metadata = 'metadata';
    case Other = 'other';
    case Repository = 'repository';
}
