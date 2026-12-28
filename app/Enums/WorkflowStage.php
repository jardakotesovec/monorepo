<?php

namespace App\Enums;

/** The step of the editorial workflow, stored in the stage_id columns. */
enum WorkflowStage: int
{
    case Submission = 1;
    case Review = 3;
    case Copyediting = 4;
    case Production = 5;
    case Done = 6;

    /**
     * Roles and assignments are configured for the first four stages. Whoever
     * works in production keeps the submission when it is done.
     */
    public function configured(): self
    {
        return $this === self::Done ? self::Production : $this;
    }

    public function label(): string
    {
        return __(match ($this->configured()) {
            self::Submission => 'manager.publication.submissionStage',
            self::Review => 'manager.publication.reviewStage',
            self::Copyediting => 'submission.copyediting',
            default => 'manager.publication.productionStage',
        });
    }

    /** @return list<self> */
    public static function configurable(): array
    {
        return [self::Submission, self::Review, self::Copyediting, self::Production];
    }
}
