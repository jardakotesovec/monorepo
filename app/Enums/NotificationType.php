<?php

namespace App\Enums;

use App\Notifications\NotificationKind;

/** What a notification is about, stored in notifications.type and in the opt-outs of users. Plugins have more. */
enum NotificationType: int implements NotificationKind
{
    case NewAnnouncement = 0x0000008;
    case SubmissionSubmitted = 0x1000001;
    case ReviewerComment = 0x1000003;
    case EditorAssignmentSubmission = 0x1000004;
    case EditorAssignmentReview = 0x1000006;
    case EditorAssignmentCopyediting = 0x1000007;
    case EditorAssignmentProduction = 0x1000008;
    case ReviewAssignment = 0x100000B;
    case DecisionAccept = 0x100000E;
    case DecisionSendToReview = 0x100000F;
    case DecisionRequestRevisions = 0x1000010;
    case DecisionRequestResubmission = 0x1000011;
    case DecisionDecline = 0x1000012;
    case DecisionSendToProduction = 0x1000013;
    case ReviewRoundStatus = 0x1000014;
    case RevisionsPending = 0x1000016;
    case CopyeditAssignment = 0x1000017;
    case LayoutAssignment = 0x1000019;
    case IndexAssignment = 0x100001A;
    case ApproveSubmission = 0x100001B;
    case GalleysNeedApprovedSubmission = 0x100001D;
    case EditorAssignmentRequired = 0x100001F;
    case DecisionRevertDecline = 0x1000020;

    /** A new task or discussion. */
    case NewTask = 0x1000021;
    case TaskActivity = 0x1000022;
    case AssignCopyeditor = 0x1000023;
    case AwaitingCopyedits = 0x1000024;
    case AwaitingGalleys = 0x1000025;
    case AssignProductionUser = 0x1000026;
    case EditorAssigned = 0x1000027;
    case PaymentRequired = 0x1000028;
    case ReviewAssignmentUpdated = 0x1000029;
    case EditorialReport = 0x100002A;
    case NewVersion = 0x100002B;
    case EditorialReminder = 0x100002C;
    case UserCommentPosted = 0x100002D;
    case UserCommentReported = 0x100002E;
    case PublicationPublished = 0x100002F;
    case DecisionNewReviewRound = 0x1000030;

    /** A message that a manager writes to everybody with a role. */
    case MessageFromJournal = 0x1000031;
    case OpenAccess = 0x300000B;
    case IssuePublished = 0x10000015;

    /** Null if users cannot turn it off. */
    public function category(): ?NotificationCategory
    {
        return array_find(NotificationCategory::cases(), fn (NotificationCategory $category) => in_array($this, $category->types(), true));
    }

    /**
     * Does it appear in the user's list of notifications? The others are only
     * sent by email, or were notices about the state of a submission.
     */
    public function isListed(): bool
    {
        return in_array($this, [
            self::ReviewAssignment, self::ReviewAssignmentUpdated,
            self::DecisionRequestRevisions, self::DecisionRequestResubmission, self::RevisionsPending,
            self::CopyeditAssignment, self::LayoutAssignment, self::IndexAssignment,
            self::EditorAssignmentRequired, self::EditorAssigned,
            self::NewTask, self::TaskActivity,
            self::NewVersion, self::PublicationPublished, self::PaymentRequired,
            self::UserCommentPosted, self::UserCommentReported,
            self::EditorialReport,
        ], true);
    }

    /** Translation key. See NotificationText for the parameters. */
    public function message(): string
    {
        return match ($this) {
            self::NewAnnouncement => 'notification.type.newAnnouncement',
            self::SubmissionSubmitted => 'notification.type.submissionSubmitted',
            self::ReviewerComment => 'notification.type.reviewerComment',
            self::EditorAssignmentSubmission, self::EditorAssignmentReview => 'notification.type.editorAssignment',
            self::EditorAssignmentCopyediting => 'notification.type.editorAssignmentEditing',
            self::EditorAssignmentProduction => 'notification.type.editorAssignmentProduction',
            self::ReviewAssignment => 'notification.type.reviewAssignment',
            self::DecisionAccept => 'notification.type.editorDecisionAccept',
            self::DecisionSendToReview => 'notification.type.editorDecisionExternalReview',
            self::DecisionRequestRevisions => 'notification.type.editorDecisionPendingRevisions',
            self::DecisionRequestResubmission => 'notification.type.editorDecisionResubmit',
            self::DecisionDecline => 'notification.type.editorDecisionDecline',
            self::DecisionSendToProduction => 'notification.type.editorDecisionSendToProduction',
            self::DecisionRevertDecline => 'notification.type.editorDecisionRevertDecline',
            self::DecisionNewReviewRound => 'notification.type.editorDecisionNewRound',
            self::ReviewRoundStatus => 'notification.type.roundStatusTitle',
            self::RevisionsPending => 'notification.type.pendingRevisions',
            self::CopyeditAssignment => 'notification.type.copyeditorRequest',
            self::LayoutAssignment => 'notification.type.layouteditorRequest',
            self::IndexAssignment => 'notification.type.indexRequest',
            self::ApproveSubmission, self::GalleysNeedApprovedSubmission => 'notification.type.approveSubmission',
            self::EditorAssignmentRequired => 'notification.type.editorAssignmentTask',
            self::NewTask => 'submission.query.new',
            self::TaskActivity => 'submission.query.activity',
            self::AssignCopyeditor => 'notification.type.assignCopyeditors',
            self::AwaitingCopyedits => 'notification.type.awaitingCopyedits',
            self::AwaitingGalleys => 'notification.type.awaitingRepresentations',
            self::AssignProductionUser => 'notification.type.assignProductionUser',
            self::EditorAssigned => 'notification.type.editorAssign',
            self::PaymentRequired => 'payment.type.publication.required',
            self::ReviewAssignmentUpdated => 'notification.type.reviewAssignmentUpdated',
            self::EditorialReport => 'notification.type.editorialReport.contents',
            self::NewVersion => 'notification.type.submissionNewVersion',
            self::EditorialReminder => 'notification.type.editorialReminder',
            self::UserCommentPosted => 'manager.userComment.moderator.commentSubmitted',
            self::UserCommentReported => 'manager.userComment.moderator.commentReported',
            self::PublicationPublished => 'notification.type.publicationPublished',
            self::MessageFromJournal => 'notification.type.messageFromJournal',
            self::OpenAccess => 'notification.type.openAccess',
            self::IssuePublished => 'notification.type.issuePublished',
        };
    }

    /** What the user turns on and off. */
    public function label(): string
    {
        return __(match ($this) {
            self::NewTask => 'notification.type.queryAdded',
            self::TaskActivity => 'notification.type.queryActivity',
            self::EditorialReport => 'notification.type.editorialReport',
            default => $this->message(),
        }, ['title' => __('common.title')]);
    }
}
