<?php

namespace App\Policies;

use App\Enums\PublishingMode;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\User;

final class IssuePolicy
{
    /** Whoever cannot see unpublished issues gets a list without them. */
    public function viewAny(User $user, Journal $journal): bool
    {
        return $user->can('viewUnpublished', $journal)
            || ($user->can('view', $journal) && $journal->publishing_mode !== PublishingMode::None);
    }

    public function view(User $user, Issue $issue): bool
    {
        return $issue->published ? $this->viewAny($user, $issue->journal) : $this->viewFuture($user, $issue->journal);
    }

    /** Those not published yet and their contents: the editorial team, not the managers of subscriptions. */
    public function viewFuture(User $user, Journal $journal): bool
    {
        return $user->can('useEditorialTools', $journal);
    }

    public function create(User $user, Journal $journal): bool
    {
        return $user->can('manageIssues', $journal);
    }

    /** Also its table of contents and its galleys, and publishing it. */
    public function update(User $user, Issue $issue): bool
    {
        return $this->create($user, $issue->journal);
    }

    public function delete(User $user, Issue $issue): bool
    {
        return $this->create($user, $issue->journal);
    }
}
