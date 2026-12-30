<?php

namespace Pkp\Core\Enums;

use Pkp\Core\Application\ApplicationDefinition;

/**
 * The step of the editorial workflow, stored in the stage_id columns.
 *
 * All that any application has. Which of them this one has is said in ApplicationDefinition::stages(), so ask configurable() or
 * reviews() for a list and never cases(), and first() for where a submission begins: on a server that is Production.
 */
enum WorkflowStage: int
{
    case Submission = 1;

    /** By the press itself, before others are asked. */
    case InternalReview = 2;

    /** The only review of most applications, the external one of a press. */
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
            self::InternalReview => 'workflow.review.internalReview',
            self::Review => count(self::reviews()) > 1 ? 'workflow.review.externalReview' : 'manager.publication.reviewStage',
            self::Copyediting => 'submission.copyediting',
            default => 'manager.publication.productionStage',
        });
    }

    /** E.g. "Review (Round 2)". Each review counts its own rounds. */
    public function roundLabel(int $round): string
    {
        return __($this === self::InternalReview ? 'submission.stage.internalReviewWithRound' : 'submission.stage.externalReviewWithRound', ['round' => $round]);
    }

    /** Has rounds and reviewers. Never compare with one of the review stages if any will do. */
    public function isReview(): bool
    {
        return $this === self::InternalReview || $this === self::Review;
    }

    /** What reviewers get to read in this stage. */
    public function filesForReview(): FileStage
    {
        return $this === self::InternalReview ? FileStage::InternalReviewFile : FileStage::ReviewFile;
    }

    /** What authors send in answer to the reviews of this stage. */
    public function revisions(): FileStage
    {
        return $this === self::InternalReview ? FileStage::InternalReviewRevision : FileStage::ReviewRevision;
    }

    /** @return list<self> those of this application, without Done */
    public static function configurable(): array
    {
        return ApplicationDefinition::current()->stages();
    }

    /** Where submissions begin. */
    public static function first(): self
    {
        return self::configurable()[0];
    }

    /** @return list<self> the review stages of this application */
    public static function reviews(): array
    {
        return array_values(array_filter(self::configurable(), fn (self $stage) => $stage->isReview()));
    }
}
