<?php

namespace App\ImportExport;

use App\Enums\PublicationStatus;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\User;
use App\Models\UserGroupMembership;
use Illuminate\Database\Eloquent\Builder;

/** What an export can be about. The interface has a list to choose from for each. */
enum Selection: string
{
    /** Every submission, whatever its stage. */
    case Submissions = 'submissions';

    /** Submissions with a version that is online. */
    case PublishedArticles = 'publishedArticles';

    case Issues = 'issues';

    case PublishedIssues = 'publishedIssues';

    /** Everybody who has a role in the journal now or will have one. */
    case Users = 'users';

    /**
     * All of them, the newest first.
     *
     * @return Builder<Submission>|Builder<Issue>|Builder<User>
     */
    public function of(Journal $journal): Builder
    {
        return match ($this) {
            self::Submissions => $journal->submissions()->getQuery()->orderByDesc('submission_id'),
            self::PublishedArticles => $journal->submissions()->getQuery()
                ->whereHas('publications', fn (Builder $publications) => $publications->where('status', PublicationStatus::Published))
                ->orderByDesc('submission_id'),
            self::Issues => $journal->issues()->getQuery()->orderByDesc('issue_id'),
            self::PublishedIssues => $journal->issues()->getQuery()->published()->orderByDesc('issue_id'),
            self::Users => User::query()
                ->whereHas('memberships', fn (Builder $memberships) => $memberships
                    /** @var Builder<UserGroupMembership> $memberships */
                    ->scopes('notEnded')
                    ->whereRelation('userGroup', 'context_id', $journal->id))
                ->orderByDesc('user_id'),
        };
    }
}
