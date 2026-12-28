<?php

namespace App\Actions\Comments;

use App\Events\CommentReported;
use App\Exceptions\StateConflict;
use App\Models\User;
use App\Models\UserComment;
use App\Models\UserCommentReport;
use Illuminate\Support\Facades\DB;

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
