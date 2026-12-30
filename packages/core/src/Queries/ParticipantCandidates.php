<?php

namespace Pkp\Core\Queries;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Queries\Concerns\SearchesPeople;

/** The people who have a role and do not work on the submission in it yet, with how many submissions they have in hand. */
final readonly class ParticipantCandidates
{
    use SearchesPeople;

    public function __construct(private Submission $submission, private UserGroup $group) {}

    /** @return LengthAwarePaginator<int, User> with `active_assignments` and `reviews_anonymously` */
    public function paginate(?string $search, bool $byAddress, ?User $except, int $perPage): LengthAwarePaginator
    {
        $query = $this->query()->when($except, fn (Builder $query) => $query->whereKeyNot($except->id));
        $this->searchPeople($query, $this->submission->context, $search, $byAddress);

        return $query
            ->withExists(['reviewAssignments as reviews_anonymously' => fn (Builder $reviews) => $reviews
                ->scopes(['active', 'hidingAuthors'])
                ->where('submission_id', $this->submission->id)])
            ->with('termRows')
            ->addSelect(['active_assignments' => $this->submissionsInHand()])
            ->orderBy('users.user_id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function contains(int $userId): bool
    {
        return $this->query()->whereKey($userId)->exists();
    }

    /**
     * How many submissions of the context they work on in any role, or review.
     *
     * @return Builder<Submission>
     */
    private function submissionsInHand(): Builder
    {
        return Submission::query()
            ->selectRaw('COUNT(*)')
            ->where('context_id', $this->submission->context_id)
            ->where('status', SubmissionStatus::Queued)
            ->where('submission_progress', '')
            ->where(fn (Builder $submissions) => $submissions
                ->whereHas('stageAssignments', fn (Builder $assignments) => $assignments->whereColumn('stage_assignments.user_id', 'users.user_id'))
                // Not a review of this one: whoever assigns may be its author.
                ->orWhereHas('reviewAssignments', fn (Builder $reviews) => $reviews
                    ->scopes('active')
                    ->whereColumn('review_assignments.reviewer_id', 'users.user_id')
                    ->where('review_assignments.submission_id', '!=', $this->submission->id)));
    }

    /** @return Builder<User> */
    private function query(): Builder
    {
        return User::query()
            ->select('users.*')
            ->where('disabled', 0)
            ->whereHas('memberships', fn (Builder $memberships) => $memberships->active()->where('user_group_id', $this->group->id))
            ->whereDoesntHave('stageAssignments', fn (Builder $assignments) => $assignments
                ->where('submission_id', $this->submission->id)
                ->where('user_group_id', $this->group->id));
    }
}
