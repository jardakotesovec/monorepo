<?php

namespace App\Mail\Variables;

use App\Enums\EditorialTaskType;
use App\Mail\Variable;
use App\Models\EditorialTask;

final class TaskVariables extends Variables
{
    public function __construct(private readonly EditorialTask $task)
    {
        parent::__construct($task->loadMissing('submission.journal')->submission->journal);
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
