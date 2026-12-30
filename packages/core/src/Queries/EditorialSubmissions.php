<?php

namespace Pkp\Core\Queries;

use Generator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Access\ContextPermission;
use Pkp\Core\Decisions\Decisions;
use Pkp\Core\Enums\EditorialView;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\ReviewRoundStatus;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Decision;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\StageAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Review\ReviewRoundProgress;

/**
 * The submissions that somebody of the editorial team can work on: all of the
 * context, or those they are assigned to.
 *
 * What concerns the review looks at its last round only. The conditions start
 * from the submissions of one stage, so that long lists of published ones cost
 * nothing.
 */
final readonly class EditorialSubmissions
{
    private const int CHUNK = 100;

    private bool $seesAll;

    public function __construct(private User $user, private Context $context)
    {
        $this->seesAll = $user->accessIn($context)->has(ContextPermission::AccessAllSubmissions);
    }

    /** @return list<EditorialView> */
    public function views(): array
    {
        return array_values(array_filter(EditorialView::cases(), fn (EditorialView $view) => $view->exists() && ($this->seesAll || ! $view->isForManagers())));
    }

    /** Whether the user can see the work of the other editors, and filter by it. */
    public function seesAll(): bool
    {
        return $this->seesAll;
    }

    /** @return array<string, int> by view, in one query */
    public function counts(): array
    {
        $query = DB::query();

        foreach ($this->views() as $view) {
            $query->selectSub($this->of($view)->toBase()->selectRaw('COUNT(*)'), $view->value);
        }

        return array_map(intval(...), (array) $query->first());
    }

    /** @return Builder<Submission> all of them without a view */
    public function of(?EditorialView $view): Builder
    {
        $query = Submission::query()->whereBelongsTo($this->context);

        if (! $this->seesAll || $view === EditorialView::Assigned) {
            $this->assignedTo($query, [$this->user->id], $this->editorialRoles());
        }

        return match ($view) {
            null => $query,
            EditorialView::Assigned, EditorialView::Active => $query->where('status', SubmissionStatus::Queued),
            EditorialView::NeedsEditor => $query->where('status', SubmissionStatus::Queued)
                ->where('submission_progress', '')
                ->whereNotExists($this->assignments(Role::deciding())->whereColumn('stage_assignments.submission_id', 'submissions.submission_id')),
            EditorialView::Submission => $this->inStage($query, WorkflowStage::Submission),
            EditorialView::Review => $query->inReview(),
            EditorialView::NeedsReviews => $query->inReview()->whereHas(
                'reviewAssignments',
                fn (Builder $reviews) => $reviews->whereIn('review_id', $this->reviews()->active()->whereNotNull('date_completed')->confirmedByEditor()->select('review_id')),
                '<', max(1, $this->context->num_reviews_per_submission),
            ),
            EditorialView::AwaitingReviews => $query->inReview()->whereExists($this->reviews()->active()->whereNull('date_completed')),
            EditorialView::ReviewsSubmitted => $query->inReview()->whereExists($this->reviews()->active()->whereNotNull('date_completed')),
            EditorialView::ReviewsOverdue => $query->inReview()->whereExists($this->reviews()->overdue()),
            EditorialView::RevisionsSubmitted => $query->inReview()->whereExists(ReviewRound::query()
                ->where('review_rounds.review_round_id', $this->currentRound())
                ->whereIn('review_rounds.status', [ReviewRoundStatus::RevisionsSubmitted, ReviewRoundStatus::ResubmissionSubmitted])),
            EditorialView::Copyediting => $this->inStage($query, WorkflowStage::Copyediting),
            EditorialView::Production => $this->inStage($query, WorkflowStage::Production),
            EditorialView::Scheduled => $query->where('status', SubmissionStatus::Scheduled),
            EditorialView::Published => $query->where('stage_id', WorkflowStage::Done),
            EditorialView::Declined => $query->where('status', SubmissionStatus::Declined),
        };
    }

    /**
     * All of them, without those that the user reviews and whose authors a reviewer must not know. For lists that tell
     * something about the authors, as their funders do.
     *
     * @return Builder<Submission>
     */
    public function withKnownAuthors(): Builder
    {
        return $this->of(null)->whereNotIn('submissions.submission_id', ReviewAssignment::query()
            ->active()->hidingAuthors()->where('reviewer_id', $this->user->id)->select('submission_id'));
    }

    /**
     * One after the other, however many there are, e.g. for a report. What the user may do with each is known
     * without another query.
     *
     * @param  Builder<Submission>  $submissions
     * @return Generator<int, Submission>
     */
    public function lazily(Builder $submissions): Generator
    {
        $access = app(AccessResolver::class);

        foreach ($submissions->lazyById(self::CHUNK, 'submission_id')->chunk(self::CHUNK) as $chunk) {
            $access->preload($this->user, $chunk);

            foreach ($chunk as $submission) {
                yield $submission;
            }

            // Of a large context it would be too much to remember.
            $access->forget();
        }
    }

    /**
     * @param  Builder<Submission>  $query
     * @param  array{sectionIds?: list<int>, categoryIds?: list<int>, issueIds?: list<int>, editorIds?: list<int>, daysInactive?: int|null, ...<string, mixed>}  $filters
     */
    public function filter(Builder $query, array $filters): void
    {
        SubmissionFilters::apply($query, $filters);

        if ($filters['editorIds'] ?? []) {
            $this->assignedTo($query, $filters['editorIds'], [Role::Manager, Role::SectionEditor, Role::Assistant]);
        }
    }

    /**
     * With everything that EditorialSubmissionResource shows, in a constant number of queries.
     *
     * @param  Builder<Submission>  $query
     * @return LengthAwarePaginator<int, Submission>
     */
    public function paginate(Builder $query, int $perPage): LengthAwarePaginator
    {
        $page = $query
            ->select('submissions.*')
            ->withCount(['files as copyedited_files' => fn (Builder $files) => $files->where('file_stage', FileStage::Copyedited)])
            // The last decision in another stage has brought it here.
            ->addSelect(['stage_entered_at' => Decision::query()
                ->selectRaw('MAX(date_decided)')
                ->whereColumn('edit_decisions.submission_id', 'submissions.submission_id')
                ->whereColumn('edit_decisions.stage_id', '<>', 'submissions.stage_id')])
            ->withExists(['decisions as has_recommended' => fn (Builder $decisions) => $decisions
                ->whereIn('decision', app(Decisions::class)->recommendations())
                ->where('editor_id', $this->user->id)
                ->where('review_round_id', $this->currentRound())])
            ->withCasts(['stage_entered_at' => 'datetime', 'has_recommended' => 'boolean'])
            ->paginate($perPage)
            ->withQueryString();

        $this->describe(new Collection($page->items()));

        return $page;
    }

    /** @param Collection<int, Submission> $submissions */
    private function describe(Collection $submissions): void
    {
        $submissions->each->setRelation('context', $this->context);
        app(SubmissionQuery::class)->prepare($submissions, $this->user);
        $submissions->loadMissing([
            'stageAssignments' => fn ($assignments) => $assignments->with('user', 'userGroup')->orderBy('stage_assignment_id'),
            'currentReviewRound.reviewAssignments' => fn ($reviews) => $reviews->with('reviewer', 'recommendation')->orderBy('review_id'),
            'currentReviewRound.authorResponse.user',
        ]);

        $rounds = $submissions->pluck('currentReviewRound')->filter();
        $status = new ReviewRoundProgress()->ofAll($rounds);
        // Some states come with time, for example that a review is overdue.
        $rounds->each(fn (ReviewRound $round) => $round->status = $status[$round->id]);
        $submissions->each(fn (Submission $submission) => $submission->currentReviewRound?->setRelation('submission', $submission));
        $submissions->each(fn (Submission $submission) => $submission->currentPublication?->setRelation('submission', $submission));
    }

    /**
     * @param  Builder<Submission>  $query
     * @return Builder<Submission>
     */
    private function inStage(Builder $query, WorkflowStage $stage): Builder
    {
        return $query->where('status', SubmissionStatus::Queued)->where('stage_id', $stage);
    }

    /**
     * @param  Builder<Submission>  $query
     * @param  list<int>  $userIds
     * @param  list<Role>  $roles
     */
    private function assignedTo(Builder $query, array $userIds, array $roles): void
    {
        $query->whereIn('submissions.submission_id', $this->assignments($roles)->whereIn('user_id', $userIds));
    }

    /**
     * @param  list<Role>  $roles
     * @return Builder<StageAssignment>
     */
    private function assignments(array $roles): Builder
    {
        return StageAssignment::query()
            ->select('stage_assignments.submission_id')
            ->whereIn('user_group_id', UserGroup::query()->select('user_group_id')
                ->where('context_id', $this->context->id)
                ->whereIn('role_id', $roles));
    }

    /** @return list<Role> those the user still has. Without the role an assignment is worth nothing. */
    private function editorialRoles(): array
    {
        return array_values(array_filter(
            [Role::Manager, Role::SectionEditor, Role::Assistant],
            fn (Role $role) => $this->user->accessIn($this->context)->hasRole($role),
        ));
    }

    /** @return Builder<ReviewAssignment> those of the last round of the submission in the outer query */
    private function reviews(): Builder
    {
        return ReviewAssignment::query()->where('review_assignments.review_round_id', $this->currentRound());
    }

    /** @return Builder<ReviewRound> the id of the last round of the submission in the outer query */
    private function currentRound(): Builder
    {
        return ReviewRound::query()
            ->from('review_rounds', 'last_round')
            ->select('last_round.review_round_id')
            ->whereColumn('last_round.submission_id', 'submissions.submission_id')
            ->orderByDesc('last_round.stage_id')
            ->orderByDesc('last_round.round')
            ->limit(1);
    }
}
