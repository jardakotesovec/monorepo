<?php

namespace Pkp\Core\ImportExport;

use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroupMembership;

/** What exports of every application can be about. */
enum CommonSelection: string implements Selection
{
    /** Every submission, whatever its stage. */
    case Submissions = 'submissions';

    /** Submissions with a version that is online. */
    case PublishedWorks = 'publishedWorks';

    /** Everybody who has a role in the context now or will have one. */
    case Users = 'users';

    public function name(): string
    {
        return $this->value;
    }

    /** @return Builder<Submission>|Builder<User> */
    public function of(Context $context): Builder
    {
        return match ($this) {
            self::Submissions => $context->submissions()->getQuery()->orderByDesc('submission_id'),
            self::PublishedWorks => $context->submissions()->getQuery()
                ->whereHas('publications', fn (Builder $publications) => $publications->where('status', PublicationStatus::Published))
                ->orderByDesc('submission_id'),
            self::Users => User::query()
                ->whereHas('memberships', fn (Builder $memberships) => $memberships
                    /** @var Builder<UserGroupMembership> $memberships */
                    ->scopes('notEnded')
                    ->whereRelation('userGroup', 'context_id', $context->id))
                ->orderByDesc('user_id'),
        };
    }

    public function choices(): string
    {
        return $this === self::Users ? UserChoices::class : SubmissionChoices::class;
    }
}
