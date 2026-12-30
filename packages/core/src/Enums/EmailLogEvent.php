<?php

namespace Pkp\Core\Enums;

/** Why an email about a submission was sent, stored in email_log.event_type. */
enum EmailLogEvent: int
{
    case RevisedVersionNotice = 0x20000001;
    case SubmissionAcknowledgement = 0x20000002;
    case PostedAcknowledgement = 0x20000003;

    case EditorToAuthor = 0x30000001;
    case EditorAssigned = 0x30000002;
    case NeedsEditor = 0x30000005;

    case EditorToReviewer = 0x40000001;
    case ReviewerThanked = 0x40000002;
    case ReviewCancelled = 0x40000003;
    case ReviewerReminded = 0x40000004;
    case ReviewAccepted = 0x40000005;
    case ReviewDeclined = 0x40000006;
    case ReviewRequested = 0x40000009;
    case ReviewRequestedAgain = 0x4000000A;
    case ReviewerRemindedAutomatically = 0x4000000B;
    case ReviewCompleted = 0x4000000C;
    case ReviewReinstated = 0x4000000D;
    case ReviewRequestResent = 0x4000000E;
    case ReviewAssignmentChanged = 0x4000000F;
    case ReviewerUnassigned = 0x40000010;

    case CopyeditorNotified = 0x50000001;
    case CopyeditingToAuthor = 0x50000002;
    case ProofreadingToAuthor = 0x60000001;
    case LayoutEditorNotified = 0x70000001;
    case LayoutCompleted = 0x70000003;
    case IndexerNotified = 0x80000001;
    case IndexCompleted = 0x80000002;

    case TaskNotice = 0x90000001;
}
