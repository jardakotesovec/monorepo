<?php

namespace Pkp\Core\Enums;

use Pkp\Core\Activity\LogEvent;

/**
 * What happened to a task or discussion, stored in event_log.event_type.
 *
 * The numbers overlap with SubmissionLogEvent: which enum applies depends on
 * what the entry belongs to.
 */
enum TaskLogEvent: int implements LogEvent
{
    case Created = 0x50000001;
    case Started = 0x50000002;
    case Closed = 0x50000003;
    case NotePosted = 0x50000005;
    case Opened = 0x50000006;
    case FileUploaded = 0x50000007;
    case DueDateModified = 0x50000008;
    case Reassigned = 0x50000009;
    case Assigned = 0x5000000A;
    case FileRemoved = 0x5000000B;
    case ParticipantsAdded = 0x5000000C;
    case ParticipantsRemoved = 0x5000000D;
    case BecameTask = 0x5000000E;

    /** Translation key of the usual text. Its parameters are fields of EventLogEntry. */
    public function message(): string
    {
        return 'submission.event.task.'.match ($this) {
            self::DueDateModified => 'datedue.modified',
            default => lcfirst($this->name),
        };
    }
}
