<?php

namespace App\Enums;

use App\Models\Galley;
use App\Models\Model;
use App\Models\Note;
use App\Models\Publication;
use App\Models\ReviewAssignment;
use App\Models\ReviewRound;
use App\Models\SubmissionFile;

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
    /** The file behind a galley. */
    case Galley = 10;
    case ProductionReady = 11;
    /** Sent along with an editorial decision. */
    case DecisionAttachment = 13;
    /** Uploaded by the author in answer to the reviews. */
    case ReviewRevision = 15;
    /** An image, style sheet etc. that belongs to another file, usually an HTML galley. */
    case Dependent = 17;
    case Discussion = 18;
    case Jats = 21;
    case BodyText = 22;
    /** Images and other media that the full text of a publication refers to. */
    case Media = 23;

    /**
     * What a new file of this stage is attached to, if anything.
     *
     * @return class-string<Model>|null
     */
    public function ownerClass(): ?string
    {
        return match ($this) {
            self::ReviewFile, self::ReviewRevision, self::DecisionAttachment => ReviewRound::class,
            self::ReviewAttachment => ReviewAssignment::class,
            self::Note, self::Discussion => Note::class,
            self::Galley => Galley::class,
            self::Dependent => SubmissionFile::class,
            self::Jats, self::BodyText, self::Media => Publication::class,
            self::Submission, self::CopyeditingDraft, self::Copyedited, self::ProductionReady => null,
        };
    }

    /** Null where it depends on what the file is attached to. */
    public function workflowStage(): ?WorkflowStage
    {
        return match ($this) {
            self::Submission => WorkflowStage::Submission,
            self::ReviewFile, self::ReviewAttachment, self::ReviewRevision, self::DecisionAttachment => WorkflowStage::Review,
            self::CopyeditingDraft, self::Copyedited => WorkflowStage::Copyediting,
            self::Galley, self::ProductionReady, self::Jats, self::BodyText, self::Media => WorkflowStage::Production,
            self::Note, self::Dependent, self::Discussion => null,
        };
    }
}
