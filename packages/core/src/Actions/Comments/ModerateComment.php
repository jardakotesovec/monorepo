<?php

namespace Pkp\Core\Actions\Comments;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserComment;
use Pkp\Core\Models\UserCommentReport;
use Pkp\Core\Notifications\Notifier;

/** What moderators do with comments and with what readers reported about them. Their notifications go once it is done. */
final readonly class ModerateComment
{
    public function __construct(private Notifier $notifier) {}

    public function approve(UserComment $comment, User $moderator): void
    {
        $this->decide($comment, $moderator, true);
    }

    public function hide(UserComment $comment, User $moderator): void
    {
        $this->decide($comment, $moderator, false);
    }

    /** Also what the writer does with a comment of their own. */
    public function delete(UserComment $comment): void
    {
        DB::transaction(function () use ($comment) {
            $this->notifier->clear($comment);
            $this->dismiss($comment->reports()->get());
            $comment->delete();
        });
    }

    /** @param Collection<int, UserCommentReport> $reports */
    public function dismiss(Collection $reports): void
    {
        DB::transaction(fn () => $reports->each(function (UserCommentReport $report) {
            $this->notifier->clear($report);
            $report->delete();
        }));
    }

    private function decide(UserComment $comment, User $moderator, bool $approved): void
    {
        DB::transaction(function () use ($comment, $moderator, $approved) {
            $comment->forceFill([
                'is_approved' => $approved,
                'approved_at' => $approved ? now() : null,
                // Kept for a hidden comment, which is how it differs from one that waits.
                'approved_by_user_id' => $moderator->id,
            ])->save();

            $this->notifier->clear($comment, NotificationType::UserCommentPosted);
        });
    }
}
