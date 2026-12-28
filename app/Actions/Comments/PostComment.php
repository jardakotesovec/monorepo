<?php

namespace App\Actions\Comments;

use App\Events\CommentPosted;
use App\Exceptions\StateConflict;
use App\Models\Submission;
use App\Models\User;
use App\Models\UserComment;
use Illuminate\Support\Facades\DB;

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
            $comment->journal()->associate($submission->journal);
            $comment->user()->associate($writer);
            $comment->save();

            CommentPosted::dispatch($comment);

            return $comment;
        });
    }
}
