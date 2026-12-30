<?php

namespace Pkp\Core\Enums;

use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Note;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\SubmissionFile;

/** What a submission file is there for, stored in submission_files.file_stage. */
enum FileStage: int
{
    case Submission = 2;
    /** Attached to a note of the submission. */
    case Note = 3;
    /** Given to the reviewers. */
    case ReviewFile = 4;
    /** Uploaded by a reviewer together with the review. */
    case ReviewAttachment = 5;
    /** The accepted version that copyediting starts from. */
    case CopyeditingDraft = 6;
    case Copyedited = 9;
    /** What readers get: the file behind a galley, or one of a publication format. */
    case Galley = 10;
    case ProductionReady = 11;
    /** Sent along with an editorial decision. */
    case DecisionAttachment = 13;
    /** Uploaded by the author in answer to the reviews. */
    case ReviewRevision = 15;
    /** An image, style sheet etc. that belongs to another file, usually an HTML galley. */
    case Dependent = 17;
    case Discussion = 18;
    /** As ReviewFile and ReviewRevision, for the internal review of a press. */
    case InternalReviewFile = 19;
    case InternalReviewRevision = 20;
    case Jats = 21;
    case BodyText = 22;
    /** Images and other media that the full text of a publication refers to. */
    case Media = 23;

    /** Galley by a name that fits every application, see ApplicationDefinition::representation(). */
    public const self Representation = self::Galley;

    /** What authors send in answer to reviews. */
    public function isRevision(): bool
    {
        return $this === self::ReviewRevision || $this === self::InternalReviewRevision;
    }

    /** @return list<self> those that files of a submission can have in this application */
    public static function used(): array
    {
        return array_values(array_filter(self::cases(), fn (self $stage) => $stage->workflowStage() === null
            || in_array($stage->workflowStage(), WorkflowStage::configurable(), true)));
    }

    /**
     * What a new file of this stage is attached to, if anything.
     *
     * @return class-string<Model>|null
     */
    public function ownerClass(): ?string
    {
        return match ($this) {
            self::ReviewFile, self::ReviewRevision, self::InternalReviewFile, self::InternalReviewRevision, self::DecisionAttachment => ReviewRound::class,
            self::ReviewAttachment => ReviewAssignment::class,
            self::Note, self::Discussion => Note::class,
            self::Representation => ApplicationDefinition::current()->representation(),
            self::Dependent => SubmissionFile::class,
            self::Jats, self::BodyText, self::Media => Publication::class,
            self::Submission, self::CopyeditingDraft, self::Copyedited, self::ProductionReady => null,
        };
    }

    /** Null where it depends on what the file is attached to. */
    public function workflowStage(): ?WorkflowStage
    {
        return match ($this) {
            self::Submission => WorkflowStage::first(),
            self::InternalReviewFile, self::InternalReviewRevision => WorkflowStage::InternalReview,
            self::ReviewFile, self::ReviewRevision => WorkflowStage::Review,
            self::CopyeditingDraft, self::Copyedited => WorkflowStage::Copyediting,
            self::Galley, self::ProductionReady, self::Jats, self::BodyText, self::Media => WorkflowStage::Production,
            self::ReviewAttachment, self::DecisionAttachment, self::Note, self::Dependent, self::Discussion => null,
        };
    }
}
