<?php

namespace Pkp\Core\Decisions;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\Decision;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\StageAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;
use Pkp\Core\Payments\Price;
use Pkp\Core\Queries\SubmissionFileQuery;
use Pkp\Core\Submissions\AssignedAuthors;

/** One type of decision for one submission as it is now: who can be told, which files can go along. */
final readonly class PossibleDecision
{
    public DecisionRules $rules;

    /** The present round, if the submission is in review. */
    public ?ReviewRound $round;

    public function __construct(public Submission $submission, public DecisionKind $type)
    {
        $this->rules = app(Decisions::class)->rulesOf($type);
        $this->round = $submission->stage_id->isReview()
            ? $submission->loadMissing('currentReviewRound')->currentReviewRound
            : null;
    }

    /** @return list<FileStage> the files that can be attached to the emails about a decision in this stage */
    public static function attachableStages(WorkflowStage $stage): array
    {
        return match ($stage) {
            WorkflowStage::Submission => [FileStage::Submission],
            WorkflowStage::InternalReview, WorkflowStage::Review => [FileStage::ReviewAttachment, $stage->filesForReview(), $stage->revisions()],
            WorkflowStage::Copyediting => [FileStage::CopyeditingDraft, FileStage::Copyedited],
            WorkflowStage::Production, WorkflowStage::Done => [FileStage::ProductionReady],
        };
    }

    /** Why it cannot be taken now, or null. */
    public function obstacle(): ?StateConflict
    {
        return once(fn () => $this->rules->obstacle($this->submission, $this->round));
    }

    /**
     * @param  int|null  $reviewRoundId  the round the editor was looking at
     *
     * @throws StateConflict
     */
    public function assertPossible(?int $reviewRoundId = null): void
    {
        if ($obstacle = $this->obstacle()) {
            throw $obstacle;
        }

        if ($reviewRoundId !== null && $reviewRoundId !== $this->round?->id) {
            throw new StateConflict('round_is_over', __('editor.submission.workflowDecision.roundIsOver'));
        }
    }

    /** Not saved. */
    public function draft(User $editor): Decision
    {
        return new Decision([
            'submission_id' => $this->submission->id,
            'review_round_id' => $this->round?->id,
            'round' => $this->round?->round,
            'stage_id' => $this->submission->stage_id,
            'editor_id' => $editor->id,
            'decision' => $this->type,
        ])->setRelation('submission', $this->submission)->setRelation('editor', $editor);
    }

    /** @return Collection<int, User> none if the authors are not told */
    public function authors(): Collection
    {
        return $this->rules->mailToAuthors($this->submission) === null ? collect() : AssignedAuthors::of($this->submission, $this->submission->stage_id);
    }

    /** @return Collection<int, ReviewAssignment> whose reviewers can be told */
    public function reviews(): Collection
    {
        return $this->round === null
            ? collect()
            : $this->rules->reviewsToAnswer($this->round)
                ->reject(fn (ReviewAssignment $review) => $review->reviewer->disabled)
                // Merged accounts can have two reviews in a round.
                ->unique('reviewer_id')
                ->values();
    }

    /** @return Collection<int, User> those who decide, if this is a recommendation to them */
    public function decidingEditors(): Collection
    {
        return $this->rules->isRecommendation()
            ? $this->people($this->submission->stageAssignments()->deciders($this->submission->stage_id)->where('recommend_only', 0))
            : collect();
    }

    /** @return EloquentCollection<int, SubmissionFile> that can go along to the next stage or round */
    public function files(User $editor): EloquentCollection
    {
        $stages = array_keys($this->rules->filesFrom());

        if ($stages === []) {
            return new EloquentCollection;
        }

        $query = $this->submission->files()
            ->with(SubmissionFileQuery::relations())
            ->whereIn('file_stage', $stages)
            ->when($this->round, fn (Builder $query) => $query->whereRelation('reviewRounds', 'review_rounds.review_round_id', $this->round->id))
            ->orderBy('submission_file_id');
        $editor->fileRulesFor($this->submission)->onlyVisible($query->getQuery());

        return $query->get();
    }

    /** What the authors have to pay, if the decision asks for it and they have not paid. */
    public function fee(): ?Price
    {
        return $this->rules->asksForFee() ? app(AuthorFee::class)->dueFor($this->submission) : null;
    }

    /**
     * @param  HasMany<StageAssignment, Submission>  $assignments
     * @return Collection<int, User>
     */
    private function people(HasMany $assignments): Collection
    {
        return User::query()
            ->where('disabled', 0)
            ->whereIn('user_id', $assignments->select('user_id'))
            ->orderBy('user_id')
            ->get();
    }
}
