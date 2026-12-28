<?php

namespace App\Enums;

/** Groups of notifications that users can turn off. */
enum NotificationCategory: string
{
    case Readers = 'notification.type.public';
    case Submissions = 'notification.type.submissions';
    case Reviewing = 'notification.type.reviewing';
    case Editors = 'user.role.editors';

    /** @return list<NotificationType> */
    public function types(): array
    {
        return match ($this) {
            self::Readers => [NotificationType::NewAnnouncement, NotificationType::IssuePublished, NotificationType::OpenAccess, NotificationType::MessageFromJournal],
            self::Submissions => [
                NotificationType::SubmissionSubmitted, NotificationType::PublicationPublished, NotificationType::EditorAssignmentRequired,
                NotificationType::NewTask, NotificationType::TaskActivity,
            ],
            self::Reviewing => [NotificationType::ReviewerComment, NotificationType::ReviewAssignmentUpdated],
            self::Editors => [NotificationType::EditorialReminder, NotificationType::EditorialReport],
        };
    }
}
