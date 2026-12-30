<?php

namespace Pkp\Core\Queries;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Pkp\Core\Enums\AuthorView;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\ReviewRoundStatus;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;

/** What somebody has written for a context, submitted or not. */
final readonly class OwnSubmissions
{
    public function __construct(private SubmissionQuery $query) {}

    /** @return list<AuthorView> */
    public function views(): array
    {
        return array_values(array_filter(AuthorView::cases(), fn (AuthorView $view) => $view->exists()));
    }

    /** @return Builder<Submission> */
    public function of(User $user, Context $context, AuthorView $view): Builder
    {
        $query = $context->submissions()->getQuery()
            ->whereHas('stageAssignments', fn (Builder $assignments) => $assignments
                ->where('user_id', $user->id)
                // Who is not an author of the context any more sees nothing.
                ->whereIn('user_group_id', $user->accessIn($context)->userGroupIds)
                ->whereIn('user_group_id', UserGroup::query()->select('user_group_id')
                    ->where('context_id', $context->id)->where('role_id', Role::Author)))
            ->when($view === AuthorView::Incomplete, fn (Builder $query) => $query->where('submission_progress', '<>', ''));

        return match ($view) {
            AuthorView::Incomplete => $query,
            AuthorView::Active => $query->where('status', SubmissionStatus::Queued),
            AuthorView::Scheduled => $query->where('status', SubmissionStatus::Scheduled),
            AuthorView::Published => $query->where('status', SubmissionStatus::Published),
            AuthorView::Declined => $query->where('status', SubmissionStatus::Declined),
            AuthorView::RevisionsRequested => $this->inRound($query, ReviewRoundStatus::RevisionsRequested, ReviewRoundStatus::ResubmissionRequested),
            AuthorView::RevisionsSubmitted => $this->inRound($query, ReviewRoundStatus::RevisionsSubmitted, ReviewRoundStatus::ResubmissionSubmitted),
        };
    }

    /**
     * With everything that OwnSubmissionResource shows, in a constant number of queries.
     *
     * @param  Builder<Submission>  $query
     * @return LengthAwarePaginator<int, Submission>
     */
    public function paginate(Builder $query, User $user, Context $context, int $perPage): LengthAwarePaginator
    {
        $page = $query
            ->withCount(['files as copyedited_files' => fn (Builder $files) => $files->where('file_stage', FileStage::Copyedited)])
            ->paginate($perPage)
            ->withQueryString();

        $submissions = new Collection($page->items());
        $submissions->each->setRelation('context', $context);
        $this->query->prepare($submissions, $user);
        $submissions->loadMissing(['currentReviewRound.reviewAssignments', 'currentReviewRound.releasedReviews.reviewer']);
        $submissions->each(fn (Submission $submission) => $submission->currentReviewRound?->setRelation('submission', $submission));
        $submissions->each(fn (Submission $submission) => $submission->currentPublication?->setRelation('submission', $submission));

        return $page;
    }

    /** @return array<string, int> by view */
    public function counts(User $user, Context $context): array
    {
        $counts = [];

        foreach ($this->views() as $view) {
            $counts[$view->value] = $this->of($user, $context, $view)->count();
        }

        return $counts;
    }

    /**
     * @param  Builder<Submission>  $query
     * @return Builder<Submission>
     */
    private function inRound(Builder $query, ReviewRoundStatus ...$statuses): Builder
    {
        return $query->where('status', SubmissionStatus::Queued)->whereIn('stage_id', WorkflowStage::reviews())
            ->whereHas('currentReviewRound', fn (Builder $rounds) => $rounds->whereIn('review_rounds.status', $statuses));
    }
}
