<?php

namespace Pkp\Core\Actions\Comments;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Events\CommentPosted;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserComment;

/** Readers comment on the current version. The discussion of older ones is closed. */
final readonly class PostComment
{
    public function handle(Submission $submission, User $writer, string $text): UserComment
    {
        $publication = $submission->currentPublication;

        if (! $publication?->isPublished()) {
            throw new StateConflict('not_published', __('api.404.resourceNotFound'));
        }

        return DB::transaction(function () use ($submission, $publication, $writer, $text) {
            $comment = $publication->userComments()->make(['comment_text' => $text]);
            $comment->context()->associate($submission->context);
            $comment->user()->associate($writer);
            $comment->save();

            CommentPosted::dispatch($comment);

            return $comment;
        });
    }
}
