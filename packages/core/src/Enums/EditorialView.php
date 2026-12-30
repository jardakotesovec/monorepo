<?php

namespace Pkp\Core\Enums;

/** The lists in which editors and assistants find the submissions they can work on. EditorialSubmissions says what is in them. */
enum EditorialView: string
{
    /** Where the user works in person. For all others it is the same as active. */
    case Assigned = 'assigned';

    /** Everything that is neither published nor declined. */
    case Active = 'active';
    case NeedsEditor = 'needsEditor';
    case Submission = 'submission';

    /** Fewer confirmed reviews than the context wants. */
    case NeedsReviews = 'needsReviews';
    case AwaitingReviews = 'awaitingReviews';
    case ReviewsSubmitted = 'reviewsSubmitted';
    case ReviewsOverdue = 'reviewsOverdue';
    case RevisionsSubmitted = 'revisionsSubmitted';
    case Review = 'review';
    case Copyediting = 'copyediting';
    case Production = 'production';
    case Scheduled = 'scheduled';
    case Published = 'published';
    case Declined = 'declined';

    /** Only for those who see all submissions of the context. */
    public function isForManagers(): bool
    {
        return $this === self::NeedsEditor;
    }

    /** Whether submissions here can be in it at all. A server has neither reviews nor copyediting. */
    public function exists(): bool
    {
        return match ($this) {
            self::NeedsReviews, self::AwaitingReviews, self::ReviewsSubmitted, self::ReviewsOverdue, self::RevisionsSubmitted, self::Review => WorkflowStage::reviews() !== [],
            self::Submission => in_array(WorkflowStage::Submission, WorkflowStage::configurable(), true),
            self::Copyediting => in_array(WorkflowStage::Copyediting, WorkflowStage::configurable(), true),
            default => true,
        };
    }

    public function label(): string
    {
        return __('submission.dashboard.view.'.match ($this) {
            self::Submission => 'submissionStageAll',
            self::Review => 'reviewAll',
            default => $this->value,
        });
    }
}
