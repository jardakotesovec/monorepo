<?php

namespace Pkp\Core\Listeners;

use Illuminate\Database\Eloquent\Collection;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Enums\Role;
use Pkp\Core\Events\CommentPosted;
use Pkp\Core\Events\CommentReported;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;
use Pkp\Core\Notifications\Notifier;

/** What the managers hear about the comments of readers. */
final readonly class TellModerators
{
    public function __construct(private Notifier $notifier) {}

    public function handleCommentPosted(CommentPosted $event): void
    {
        $context = $event->comment->context;
        $this->notifier->send(NotificationType::UserCommentPosted, $context, $this->moderators($context), $event->comment);
    }

    public function handleCommentReported(CommentReported $event): void
    {
        $context = $event->report->comment->context;
        $this->notifier->send(NotificationType::UserCommentReported, $context, $this->moderators($context), $event->report);
    }

    /** @return Collection<int, User> */
    private function moderators(Context $context): Collection
    {
        return User::query()->inRole($context, Role::Manager)->get();
    }
}
