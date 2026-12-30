<?php

namespace Pkp\Core\Queries;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Pkp\Core\Decisions\Decisions;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Http\Resources\Review\ReviewRoundResource;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;
use Pkp\Core\Review\ReviewRoundProgress;
use Pkp\Core\Submissions\AssignedAuthors;

/** The review rounds of a submission with what ReviewRoundResource shows, in the same number of queries however many there are. */
final readonly class ReviewRoundQuery
{
    public function __construct(private ReviewRoundProgress $progress) {}

    /** @return Collection<int, ReviewRoundResource> by id, the first round of the first stage first */
    public function of(Submission $submission): Collection
    {
        $rounds = $submission->reviewRounds()
            ->withExists(['decisions as asked_for_revisions' => fn (Builder $decisions) => $decisions->whereIn('decision', app(Decisions::class)->like(DecisionType::RequestRevisions, DecisionType::RequestResubmission))])
            ->with(['reviewAssignments' => fn ($reviews) => $reviews->without('settingRows'), 'authorResponse.user'])
            ->newestFirst()
            ->get()
            ->reverse()
            ->each->setRelation('submission', $submission->loadMissing('context'))
            ->toBase();
        $statuses = $this->progress->ofAll($rounds);
        $current = $rounds->last()?->id;
        $authors = $rounds->unique('stage_id')->mapWithKeys(fn (ReviewRound $round) => [$round->stage_id->value => AssignedAuthors::of($submission, $round->stage_id)]);

        return $rounds->keyBy('review_round_id')->map(fn (ReviewRound $round) => new ReviewRoundResource($round, $statuses[$round->id], $round->id === $current, $authors[$round->stage_id->value]));
    }

    public function find(ReviewRound $round): ReviewRoundResource
    {
        return $this->of($round->submission)[$round->id];
    }
}
