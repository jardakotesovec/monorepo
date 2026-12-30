<?php

namespace Pkp\Core\Enums;

/**
 * What a contributor role of a context means to other systems. The context
 * names its roles as it likes and may have several of one type.
 */
enum ContributorRoleType: string
{
    case Author = 'AUTHOR';
    case Editor = 'EDITOR';
    case Chair = 'CHAIR';
    case Reviewer = 'REVIEWER';
    case ReviewAssistant = 'REVIEW_ASSISTANT';
    case StatisticsReviewer = 'STATS_REVIEWER';
    case ExternalReviewer = 'REVIEWER_EXTERNAL';
    case Reader = 'READER';
    case Translator = 'TRANSLATOR';
    case Other = 'OTHER';
}
