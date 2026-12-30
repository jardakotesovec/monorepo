<?php

namespace Pkp\Core\Policies;

use Illuminate\Auth\Access\Response;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserComment;

/** Nothing here works while the context does not have comments. */
final class UserCommentPolicy
{
    /** Read what is approved. Also for visitors who are not signed in. */
    public function read(?User $reader, Context $context): bool
    {
        return $context->enable_public_comments;
    }

    public function create(User $user, Context $context): bool
    {
        return $context->enable_public_comments && $user->can('view', $context);
    }

    public function moderate(User $user, Context $context): bool
    {
        return $context->enable_public_comments && $user->can('moderateComments', $context);
    }

    /** Approve, hide, and what was reported. */
    public function update(User $user, UserComment $comment): bool
    {
        return $this->moderate($user, $comment->context);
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
            ! $this->create($user, $comment->context) => Response::deny(),
            $allowed => Response::allow(),
            $comment->is_approved || $comment->user_id === $user->id => Response::deny(),
            default => Response::denyAsNotFound(),
        };
    }
}
