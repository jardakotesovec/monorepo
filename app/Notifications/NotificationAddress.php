<?php

namespace App\Notifications;

use App\Enums\NotificationType;
use App\Models\Announcement;
use App\Models\EditorialTask;
use App\Models\Journal;
use App\Models\OpenPayment;
use App\Models\Publication;
use App\Models\ReviewAssignment;
use App\Models\User;
use App\Models\UserComment;
use App\Models\UserCommentReport;
use App\Models\UserNotification;
use App\Routing\Page;

/** The page to go to from a notification. The notification has to be loaded by NotificationList. */
final readonly class NotificationAddress
{
    public function __construct(private UserNotification $notification, private User $reader) {}

    /** Null if there is nothing to see any more. */
    public function url(): ?string
    {
        $journal = $this->notification->journal;
        $owner = $this->notification->owner;

        return match (true) {
            $journal === null => null,
            $this->notification->type === NotificationType::EditorialReport => url("$journal->path/stats/editorial"),
            $owner === null => null,
            // For readers, and in the version that it is about.
            $owner instanceof Publication => Page::article($journal, $owner),
            $owner instanceof Announcement => url("$journal->path/announcement/view/$owner->id"),
            $owner instanceof UserComment => url("$journal->path/management/settings/userComments?commentId=$owner->id"),
            $owner instanceof UserCommentReport => url("$journal->path/management/settings/userComments?commentId=$owner->user_comment_id&reportId=$owner->id"),
            $owner instanceof OpenPayment => url("$journal->path/payment/pay/$owner->id"),
            $owner instanceof ReviewAssignment && $owner->reviewer_id === $this->reader->id => Page::review($journal, $owner),
            default => $this->submission($journal),
        };
    }

    private function submission(Journal $journal): ?string
    {
        $owner = $this->notification->owner;
        $id = new NotificationText($this->notification)->submissionId();

        return $id === null ? null : Page::submission($journal, $id, $this->reader, $owner instanceof EditorialTask ? $owner->stage_id : null);
    }
}
