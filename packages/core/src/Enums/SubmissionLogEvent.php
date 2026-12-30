<?php

namespace Pkp\Core\Enums;

use Pkp\Core\Activity\LogEvent;

/** What happened to a submission or one of its files, stored in event_log.event_type. See also TaskLogEvent. */
enum SubmissionLogEvent: int implements LogEvent
{
    case NotePosted = 0x01000000;
    case MessageSent = 0x01000001;

    case Submitted = 0x10000001;
    case MetadataUpdated = 0x10000002;
    case ParticipantAdded = 0x10000003;
    case ParticipantRemoved = 0x10000004;
    case ParticipantChanged = 0x1000000B;
    case Published = 0x10000006;
    case Unpublished = 0x10000007;
    case VersionCreated = 0x10000008;
    case CopyrightAgreed = 0x10000009;
    case Imported = 0x1000000A;

    case DecisionMade = 0x30000003;
    case RecommendationMade = 0x30000004;
    case DecisionEmailSent = 0x30000007;

    case ReviewerAssigned = 0x40000001;
    case ReviewReinstated = 0x40000005;
    case ReviewAccepted = 0x40000006;
    case ReviewDeclined = 0x40000007;
    case ReviewUnconsidered = 0x40000009;
    case ReviewDueDateSet = 0x40000011;
    case ReviewCleared = 0x40000014;
    case ReviewRecommendationByProxy = 0x40000016;
    case ReviewReady = 0x40000018;
    case ReviewConfirmed = 0x40000019;
    case ReviewerReminded = 0x40000020;
    case ReviewerRemindedAutomatically = 0x40000021;
    case ReviewRecommendationModified = 0x40000022;
    case ReviewCommentsModified = 0x40000023;
    case ReviewFormResponseModified = 0x40000024;
    case ReviewCompetingInterestsModified = 0x40000025;
    case AuthorResponseRequested = 0x40000026;
    case AuthorResponseSubmitted = 0x40000027;
    case AuthorResponseModified = 0x40000028;
    case AuthorResponseConfirmed = 0x40000029;
    case AuthorResponseUnconfirmed = 0x4000002A;
    case AuthorResponseDeleted = 0x4000002B;

    case FileUploaded = 0x50000001;
    case FileDeleted = 0x50000002;
    case FileRevised = 0x50000008;
    case FileEdited = 0x50000010;

    case OrcidWorkSent = 0x60000001;
    case OrcidWorkFailed = 0x60000002;
    case OrcidReviewSent = 0x60000003;
    case OrcidReviewFailed = 0x60000004;

    /** Something of a plugin, which gives the message. */
    case PluginEvent = 0x70000001;

    /** Translation key of the usual text. Its parameters are fields of EventLogEntry. */
    public function message(): string
    {
        return match ($this) {
            self::NotePosted => 'informationCenter.history.notePosted',
            self::MessageSent => 'informationCenter.history.messageSent',
            self::Submitted => 'submission.event.submissionSubmitted',
            self::MetadataUpdated => 'submission.event.general.metadataUpdated',
            self::ParticipantAdded => 'submission.event.participantAdded',
            self::ParticipantRemoved => 'submission.event.participantRemoved',
            self::ParticipantChanged => 'submission.event.participantChanged',
            self::Published => 'publication.event.published',
            self::Unpublished => 'publication.event.unpublished',
            self::VersionCreated => 'publication.event.versionCreated',
            self::CopyrightAgreed => 'submission.event.copyrightAgreed',
            self::Imported => 'submission.event.imported',
            self::DecisionMade => 'log.editor.decision',
            self::RecommendationMade => 'log.editor.recommendation',
            self::DecisionEmailSent => 'submission.event.decisionReviewerEmailSent',
            self::ReviewerAssigned => 'log.review.reviewerAssigned',
            self::ReviewReinstated => 'log.review.reviewReinstated',
            self::ReviewAccepted => 'log.review.reviewAccepted',
            self::ReviewDeclined => 'log.review.reviewDeclined',
            self::ReviewUnconsidered => 'log.review.reviewUnconsidered',
            self::ReviewDueDateSet => 'log.review.reviewDueDateSet',
            self::ReviewCleared => 'log.review.reviewCleared',
            self::ReviewRecommendationByProxy => 'log.review.reviewRecommendationSetByProxy',
            self::ReviewReady => 'log.review.reviewReady',
            self::ReviewConfirmed => 'log.review.reviewConfirmed',
            self::ReviewerReminded => 'submission.event.reviewer.reviewerReminded',
            self::ReviewerRemindedAutomatically => 'submission.event.reviewer.reviewerRemindedAuto',
            self::ReviewRecommendationModified => 'submission.event.review.field.modified.reviewerRecommendation',
            self::ReviewCommentsModified => 'submission.event.review.field.modified.comments',
            self::ReviewFormResponseModified => 'submission.event.review.field.modified.formResponse',
            self::ReviewCompetingInterestsModified => 'submission.event.review.field.modified.reviewerCompetingInterests',
            self::AuthorResponseRequested => 'submission.event.review.authorResponse.requested',
            self::AuthorResponseSubmitted => 'submission.event.review.authorResponse.submitted',
            self::AuthorResponseModified => 'submission.event.review.authorResponse.modified',
            self::AuthorResponseConfirmed => 'submission.event.review.authorResponse.confirmed',
            self::AuthorResponseUnconfirmed => 'submission.event.review.authorResponse.reverted',
            self::AuthorResponseDeleted => 'submission.event.review.authorResponse.deleted',
            self::FileUploaded => 'submission.event.fileUploaded',
            self::FileDeleted => 'submission.event.fileDeleted',
            self::FileRevised => 'submission.event.revisionUploaded',
            self::FileEdited => 'submission.event.fileEdited',
            self::OrcidWorkSent => 'submission.event.orcid.workSent',
            self::OrcidWorkFailed => 'submission.event.orcid.workFailed',
            self::OrcidReviewSent => 'submission.event.orcid.reviewSent',
            self::OrcidReviewFailed => 'submission.event.orcid.reviewFailed',
            self::PluginEvent => 'submission.event.general.defaultEvent',
        };
    }

    /** Is it about the work of one reviewer, whose name may be a secret? */
    public function concernsReviewer(): bool
    {
        return $this->value >= self::ReviewerAssigned->value && $this->value <= self::ReviewCompetingInterestsModified->value;
    }
}
