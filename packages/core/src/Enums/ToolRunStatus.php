<?php

namespace Pkp\Core\Enums;

/** How far an import or export is. */
enum ToolRunStatus: string
{
    /** In the queue. */
    case Waiting = 'waiting';

    case Running = 'running';

    /** There can be warnings. */
    case Done = 'done';

    case Failed = 'failed';

    public function isFinished(): bool
    {
        return in_array($this, [self::Done, self::Failed], true);
    }
}
