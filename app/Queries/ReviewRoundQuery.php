<?php

namespace App\Queries;

use App\Enums\DecisionType;
use App\Enums\WorkflowStage;
use App\Http\Resources\Review\ReviewRoundResource;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Review\ReviewRoundProgress;
use App\Submissions\AssignedAuthors;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** The review rounds of a submission with what ReviewRoundResource shows, in the same number of queries however many there are. */
final readonly class ReviewRoundQuery
{
    public function __construct(private ReviewRoundProgress $progress) {}

    /** @return Collection<int, ReviewRoundResource> by id, the first round first */
    public function of(Submission $submission): Collection
    {
        $rounds = $submission->reviewRounds()
            ->withExists(['decisions as asked_for_revisions' => fn (Builder $decisions) => $decisions->whereIn('decision', [DecisionType::RequestRevisions, DecisionType::RequestResubmission])])
            ->with(['reviewAssignments' => fn ($reviews) => $reviews->without('settingRows'), 'authorResponse.user'])
            ->orderBy('round')
            ->orderBy('review_round_id')
            ->get()
            ->each->setRelation('submission', $submission->loadMissing('journal'))
            ->toBase();
        $statuses = $this->progress->ofAll($rounds);
        $current = $rounds->last()?->id;
        $authors = $rounds->isEmpty() ? collect() : AssignedAuthors::of($submission, WorkflowStage::Review);

        return $rounds->keyBy('review_round_id')->map(fn (ReviewRound $round) => new ReviewRoundResource($round, $statuses[$round->id], $round->id === $current, $authors));
    }

    public function find(ReviewRound $round): ReviewRoundResource
    {
        return $this->of($round->submission)[$round->id];
    }
}
