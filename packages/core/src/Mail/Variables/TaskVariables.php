<?php

namespace Pkp\Core\Mail\Variables;

use Pkp\Core\Enums\EditorialTaskType;
use Pkp\Core\Mail\Variable;
use Pkp\Core\Models\EditorialTask;

final class TaskVariables extends Variables
{
    public function __construct(private readonly EditorialTask $task)
    {
        parent::__construct($task->loadMissing('submission.context')->submission->context);
    }

    #[Variable('emailTemplate.variable.task.dateDue')]
    public function taskDueDate(): string
    {
        return $this->task->type === EditorialTaskType::Task ? (string) $this->shortDate($this->task->date_due) : '';
    }

    #[Variable('emailTemplate.variable.task.taskOwnerName')]
    public function taskOwnerName(): string
    {
        return $this->task->type === EditorialTaskType::Task
            ? (string) $this->task->loadMissing('participants.user')->participants->firstWhere('is_responsible', true)?->user->name()
            : '';
    }
}
