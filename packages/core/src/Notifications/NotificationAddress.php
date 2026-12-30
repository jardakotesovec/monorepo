<?php

namespace Pkp\Core\Notifications;

use Illuminate\Database\Eloquent\Model;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Extensions\Contracts\NotificationOwner;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Models\Announcement;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\EditorialTask;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserComment;
use Pkp\Core\Models\UserCommentReport;
use Pkp\Core\Models\UserNotification;
use Pkp\Core\Routing\Page;

/** The page to go to from a notification. The notification has to be loaded by NotificationList. */
final readonly class NotificationAddress
{
    public function __construct(private UserNotification $notification, private User $reader) {}

    /** Null if there is nothing to see any more. */
    public function url(): ?string
    {
        $context = $this->notification->context;
        $owner = $this->notification->owner;

        return match (true) {
            $context === null => null,
            $this->notification->type === NotificationType::EditorialReport => url("$context->path/stats/editorial"),
            $owner === null => null,
            // For readers, and in the version that it is about.
            $owner instanceof Publication => Page::article($context, $owner),
            $owner instanceof Announcement => url("$context->path/announcement/view/$owner->id"),
            $owner instanceof UserComment => url("$context->path/management/settings/userComments?commentId=$owner->id"),
            $owner instanceof UserCommentReport => url("$context->path/management/settings/userComments?commentId=$owner->user_comment_id&reportId=$owner->id"),
            $owner instanceof ReviewAssignment && $owner->reviewer_id === $this->reader->id => Page::review($context, $owner),
            default => $this->ofApplication($owner)?->url($owner, $context) ?? $this->submission($context),
        };
    }

    private function ofApplication(Model $owner): ?NotificationOwner
    {
        return array_find(app(Extensions::class)->all(NotificationOwner::class), fn (NotificationOwner $kind) => is_a($owner, $kind->model()));
    }

    private function submission(Context $context): ?string
    {
        $owner = $this->notification->owner;
        $id = new NotificationText($this->notification)->submissionId();

        return $id === null ? null : Page::submission($context, $id, $this->reader, $owner instanceof EditorialTask ? $owner->stage_id : null);
    }
}
