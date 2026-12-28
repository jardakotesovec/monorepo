<?php

namespace App\Queries;

use App\Enums\AuthorView;
use App\Enums\FileStage;
use App\Enums\ReviewRoundStatus;
use App\Enums\Role;
use App\Enums\SubmissionStatus;
use App\Enums\WorkflowStage;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/** What somebody has written for a journal, submitted or not. */
final readonly class OwnSubmissions
{
    public function __construct(private SubmissionQuery $query) {}

    /** @return Builder<Submission> */
    public function of(User $user, Journal $journal, AuthorView $view): Builder
    {
        $query = $journal->submissions()->getQuery()
            ->whereHas('stageAssignments', fn (Builder $assignments) => $assignments
                ->where('user_id', $user->id)
                // Who is not an author of the journal any more sees nothing.
                ->whereIn('user_group_id', $user->accessIn($journal)->userGroupIds)
                ->whereIn('user_group_id', UserGroup::query()->select('user_group_id')
                    ->where('context_id', $journal->id)->where('role_id', Role::Author)))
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
    public function paginate(Builder $query, User $user, Journal $journal, int $perPage): LengthAwarePaginator
    {
        $page = $query
            ->withCount(['files as copyedited_files' => fn (Builder $files) => $files->where('file_stage', FileStage::Copyedited)])
            ->paginate($perPage)
            ->withQueryString();

        $submissions = new Collection($page->items());
        $submissions->each->setRelation('journal', $journal);
        $this->query->prepare($submissions, $user);
        $submissions->loadMissing(['currentPublication.issue', 'currentReviewRound.reviewAssignments', 'currentReviewRound.releasedReviews.reviewer']);
        $submissions->each(fn (Submission $submission) => $submission->currentReviewRound?->setRelation('submission', $submission));

        return $page;
    }

    /** @return array<string, int> by view */
    public function counts(User $user, Journal $journal): array
    {
        $counts = [];

        foreach (AuthorView::cases() as $view) {
            $counts[$view->value] = $this->of($user, $journal, $view)->count();
        }

        return $counts;
    }

    /**
     * @param  Builder<Submission>  $query
     * @return Builder<Submission>
     */
    private function inRound(Builder $query, ReviewRoundStatus ...$statuses): Builder
    {
        return $query->where('status', SubmissionStatus::Queued)->where('stage_id', WorkflowStage::Review)
            ->whereHas('currentReviewRound', fn (Builder $rounds) => $rounds->whereIn('review_rounds.status', $statuses));
    }
}
