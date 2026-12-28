<?php

namespace App\Policies;

use App\Models\Journal;
use App\Models\User;
use App\Models\UserComment;
use Illuminate\Auth\Access\Response;

/** Nothing here works while the journal does not have comments. */
final class UserCommentPolicy
{
    /** Read what is approved. Also for visitors who are not signed in. */
    public function read(?User $reader, Journal $journal): bool
    {
        return $journal->enable_public_comments;
    }

    public function create(User $user, Journal $journal): bool
    {
        return $journal->enable_public_comments && $user->can('view', $journal);
    }

    public function moderate(User $user, Journal $journal): bool
    {
        return $journal->enable_public_comments && $user->can('moderateComments', $journal);
    }

    /** Approve, hide, and what was reported. */
    public function update(User $user, UserComment $comment): bool
    {
        return $this->moderate($user, $comment->journal);
    }

    public function delete(User $user, UserComment $comment): Response
    {
        return $this->ifVisible($user, $comment, $comment->user_id === $user->id || $this->update($user, $comment));
    }

    public function report(User $user, UserComment $comment): Response
    {
        return $this->ifVisible($user, $comment, $comment->is_approved && $comment->user_id !== $user->id);
    }

    /** That there is a comment which waits is known to its writer and the moderators only. */
    private function ifVisible(User $user, UserComment $comment, bool $allowed): Response
    {
        return match (true) {
            ! $this->create($user, $comment->journal) => Response::deny(),
            $allowed => Response::allow(),
            $comment->is_approved || $comment->user_id === $user->id => Response::deny(),
            default => Response::denyAsNotFound(),
        };
    }
}
