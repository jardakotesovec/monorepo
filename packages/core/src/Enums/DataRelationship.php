<?php

namespace Pkp\Core\Enums;

/** What a dataset has to do with the article that cites it. */
enum DataRelationship: string
{
    case Supporting = 'supporting';
    case Generated = 'generated';
    case Analyzed = 'analyzed';
    case NonAnalyzed = 'non-analyzed';
}
