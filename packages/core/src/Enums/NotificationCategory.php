<?php

namespace Pkp\Core\Enums;

/** Groups of notifications that users can turn off. */
enum NotificationCategory: string
{
    case Readers = 'notification.type.public';
    case Submissions = 'notification.type.submissions';
    case Reviewing = 'notification.type.reviewing';
    case Editors = 'user.role.editors';

    /** @return list<NotificationType> those of the core. NotificationTypes knows all */
    public function types(): array
    {
        return match ($this) {
            self::Readers => [NotificationType::NewAnnouncement, NotificationType::MessageFromContext],
            self::Submissions => [
                NotificationType::SubmissionSubmitted, NotificationType::PublicationPublished, NotificationType::EditorAssignmentRequired,
                NotificationType::NewTask, NotificationType::TaskActivity,
            ],
            self::Reviewing => [NotificationType::ReviewerComment, NotificationType::ReviewAssignmentUpdated],
            self::Editors => [NotificationType::EditorialReminder, NotificationType::EditorialReport],
        };
    }
}
