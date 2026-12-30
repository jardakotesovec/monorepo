<?php

namespace Pkp\Core\Enums;

/** Worked out by EditorialTask::status(), not stored. */
enum EditorialTaskStatus: string
{
    case Pending = 'pending';
    case InProgress = 'inProgress';
    case Closed = 'closed';
}
