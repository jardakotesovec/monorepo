<?php

namespace Pkp\Core\Queries;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Affiliation;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroupMembership;
use Pkp\Core\Queries\Concerns\SearchesPeople;
use Pkp\Core\Review\ReviewerCandidate;

/** The people an editor can ask to review a submission in a round, and how they have reviewed so far. */
final readonly class ReviewerCandidates
{
    use SearchesPeople;

    /** @param bool $reviewers those whose role takes part in the stage of the round, or the people who are no reviewers of the context at all and would have to become some first */
    public function __construct(private Submission $submission, private ReviewRound $round, private bool $reviewers = true) {}

    /**
     * Those who reviewed the round before come first.
     *
     * @param  array{ratingFrom?: int|null, completedFrom?: int|null, activeFrom?: int|null, activeTo?: int|null, daysSinceAssignedFrom?: int|null, daysSinceAssignedTo?: int|null, averageDaysTo?: int|null}  $filters
     * @return LengthAwarePaginator<int, ReviewerCandidate>
     */
    public function paginate(?string $search, bool $byAddress, array $filters, int $perPage): LengthAwarePaginator
    {
        $query = $this->query()
            ->when($this->reviewers, fn (Builder $query) => $query->whereHas('memberships', $this->reviewsInThisStage(...)))
            ->unless($this->reviewers, fn (Builder $query) => $query->whereDoesntHave('memberships', $this->isReviewer(...)))
            ->ofContext($this->submission->context)
            ->where('disabled', 0);

        $this->searchPeople($query, $this->submission->context, $search, $byAddress);
        $this->filter($query, $filters);

        $previous = $this->previousReviewers();
        $page = $query
            ->when($previous->isNotEmpty(), fn (Builder $query) => $query->orderByRaw(
                'CASE WHEN users.user_id IN ('.implode(',', array_fill(0, $previous->count(), '?')).') THEN 0 ELSE 1 END', $previous->all(),
            ))
            ->orderBy('users.user_id')
            ->paginate($perPage)
            ->withQueryString();

        return $page->setCollection($this->describe(EloquentCollection::make($page->items()), $previous));
    }

    public function find(User $user): ReviewerCandidate
    {
        return $this->describe($this->query()->whereKey($user->id)->get(), $this->previousReviewers())->firstOrFail();
    }

    /** @return Builder<User> */
    private function query(): Builder
    {
        return User::query()
            ->select('users.*')
            ->leftJoinSub($this->statistics(), 'reviewer_statistics', 'reviewer_statistics.reviewer_id', 'users.user_id')
            ->addSelect('reviewer_statistics.*')
            ->with(['memberships.userGroup', 'termRows']);
    }

    /** One row for each reviewer. In all contexts of the site, if they share it. */
    private function statistics(): QueryBuilder
    {
        $days = DB::getDriverName() === 'pgsql'
            ? "DATE_PART('day', date_completed - date_notified)"
            : 'DATEDIFF(date_completed, date_notified)';

        return DB::table('review_assignments')
            ->when(Site::current()->disable_shared_reviewer_statistics, fn (QueryBuilder $query) => $query
                ->join('submissions', 'submissions.submission_id', 'review_assignments.submission_id')
                ->where('submissions.context_id', $this->submission->context_id))
            ->groupBy('reviewer_id')
            ->select('reviewer_id')
            ->selectRaw('MAX(date_assigned) AS last_assigned')
            ->selectRaw('COUNT(CASE WHEN date_completed IS NULL AND declined = 0 AND cancelled = 0 THEN 1 END) AS active_reviews')
            ->selectRaw('COUNT(CASE WHEN date_completed IS NOT NULL AND declined = 0 THEN 1 END) AS completed_reviews')
            ->selectRaw('SUM(declined) AS declined_reviews')
            ->selectRaw('SUM(cancelled) AS cancelled_reviews')
            ->selectRaw("AVG($days) AS average_days")
            ->selectRaw('AVG(quality) AS average_quality');
    }

    /** @param array<string, int|null> $filters */
    private function filter(Builder $query, array $filters): void
    {
        $columns = [
            'ratingFrom' => ['average_quality', '>='],
            'completedFrom' => ['completed_reviews', '>='],
            'activeFrom' => ['active_reviews', '>='],
            'activeTo' => ['active_reviews', '<='],
            'averageDaysTo' => ['average_days', '<='],
        ];

        foreach (array_intersect_key($columns, array_filter($filters, is_int(...))) as $name => [$column, $operator]) {
            // Who has never been asked has done nothing, which is a number as well.
            str_ends_with($column, '_reviews')
                ? $query->whereRaw("COALESCE(reviewer_statistics.$column, 0) $operator ?", [$filters[$name]])
                : $query->where("reviewer_statistics.$column", $operator, $filters[$name]);
        }

        $query
            ->when($filters['daysSinceAssignedFrom'] ?? null, fn (Builder $query, int $days) => $query->where('last_assigned', '<', today()->subDays($days - 1)))
            ->when(isset($filters['daysSinceAssignedTo']), fn (Builder $query) => $query->where('last_assigned', '>=', today()->subDays($filters['daysSinceAssignedTo'])));
    }

    /** @param Builder<UserGroupMembership> $memberships */
    private function isReviewer(Builder $memberships): void
    {
        $memberships->active()->whereHas('userGroup', fn (Builder $groups) => $groups
            ->where('context_id', $this->submission->context_id)
            ->where('role_id', Role::Reviewer));
    }

    /** @param Builder<UserGroupMembership> $memberships */
    private function reviewsInThisStage(Builder $memberships): void
    {
        $this->isReviewer($memberships);
        $memberships->whereRelation('userGroup.stages', 'stage_id', $this->round->stage_id);
    }

    /** @return Collection<int, int> ids */
    private function previousReviewers(): Collection
    {
        return $this->round->round === 1 ? collect() : ReviewAssignment::query()->active()
            ->where('submission_id', $this->submission->id)
            ->where('round', $this->round->round - 1)
            ->whereNotNull('date_completed')
            ->pluck('reviewer_id');
    }

    /**
     * @param  EloquentCollection<int, User>  $users
     * @param  Collection<int, int>  $previous
     * @return Collection<int, ReviewerCandidate>
     */
    private function describe(EloquentCollection $users, Collection $previous): Collection
    {
        $assigned = $this->round->reviewAssignments()->whereIn('reviewer_id', $users->modelKeys())->pluck('reviewer_id');
        $participants = $this->submission->stageAssignments()->whereIn('user_id', $users->modelKeys())->pluck('user_id');
        $affiliations = $this->affiliationsOfAuthors();

        return $users->toBase()->map(fn (User $user) => new ReviewerCandidate(
            $user,
            $assigned->contains($user->id),
            $previous->contains($user->id),
            $participants->contains($user->id) || $user->memberships->contains(fn (UserGroupMembership $role) => $role->isActive()
                && in_array($role->userGroup->context_id, [null, $this->submission->context_id], true)
                && in_array($role->userGroup->role_id, [Role::SiteAdmin, Role::Manager], true)),
            array_intersect($this->normalize($user->affiliation->all()), $affiliations) !== [],
        ));
    }

    /** @return list<string> */
    private function affiliationsOfAuthors(): array
    {
        $contributors = $this->submission->currentPublication()->with('contributors.affiliations')->first()->contributors ?? collect();

        return $this->normalize($contributors
            ->flatMap(fn (Contributor $contributor) => $contributor->affiliations)
            ->flatMap(fn (Affiliation $affiliation) => [...array_values($affiliation->name->all()), $affiliation->displayName()])
            ->all());
    }

    /**
     * @param  array<array-key, string|null>  $names
     * @return list<string>
     */
    private function normalize(array $names): array
    {
        return array_values(array_filter(Arr::map($names, fn (?string $name) => Str::lower(trim((string) $name)))));
    }
}
