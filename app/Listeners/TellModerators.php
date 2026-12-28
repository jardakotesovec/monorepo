<?php

namespace App\Listeners;

use App\Enums\NotificationType;
use App\Enums\Role;
use App\Events\CommentPosted;
use App\Events\CommentReported;
use App\Models\Journal;
use App\Models\User;
use App\Notifications\Notifier;
use Illuminate\Database\Eloquent\Collection;

/** What the managers hear about the comments of readers. */
final readonly class TellModerators
{
    public function __construct(private Notifier $notifier) {}

    public function handleCommentPosted(CommentPosted $event): void
    {
        $journal = $event->comment->journal;
        $this->notifier->send(NotificationType::UserCommentPosted, $journal, $this->moderators($journal), $event->comment);
    }

    public function handleCommentReported(CommentReported $event): void
    {
        $journal = $event->report->comment->journal;
        $this->notifier->send(NotificationType::UserCommentReported, $journal, $this->moderators($journal), $event->report);
    }

    /** @return Collection<int, User> */
    private function moderators(Journal $journal): Collection
    {
        return User::query()->inRole($journal, Role::Manager)->get();
    }
}
