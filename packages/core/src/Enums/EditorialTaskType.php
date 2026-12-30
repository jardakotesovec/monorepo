<?php

namespace Pkp\Core\Enums;

/** Stored in the type column of edit_tasks and edit_task_templates. */
enum EditorialTaskType: int
{
    case Discussion = 1;

    /** Has a due date and one person who is responsible. */
    case Task = 2;

    public function label(): string
    {
        return match ($this) {
            self::Discussion => __('submission.task.typeDiscussion'),
            self::Task => __('submission.task.typeTask'),
        };
    }
}
