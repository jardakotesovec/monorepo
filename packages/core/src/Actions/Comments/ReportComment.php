<?php

namespace Pkp\Core\Actions\Comments;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Events\CommentReported;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserComment;
use Pkp\Core\Models\UserCommentReport;

final readonly class ReportComment
{
    public function handle(UserComment $comment, User $reader, string $note): UserCommentReport
    {
        return DB::transaction(function () use ($comment, $reader, $note) {
            // Two reports of the same person at once wait for each other here.
            $comment->newQuery()->whereKey($comment->id)->lockForUpdate()->firstOrFail();

            if ($comment->reports()->whereBelongsTo($reader, 'user')->exists()) {
                throw new StateConflict('already_reported', __('userComment.alreadyReported'));
            }

            $report = $comment->reports()->make(['note' => $note]);
            $report->user()->associate($reader)->save();

            CommentReported::dispatch($report);

            return $report;
        });
    }
}
