<?php

namespace Pkp\Core\Activity;

use BackedEnum;

/**
 * Something that is written in the history: SubmissionLogEvent, TaskLogEvent, or an enum of the application, which it names
 * in casts() of its definition for `event_type` of EventLogEntry.
 */
interface LogEvent extends BackedEnum
{
    /** Translation key of the usual text. Its parameters are fields of EventLogEntry. */
    public function message(): string;
}
