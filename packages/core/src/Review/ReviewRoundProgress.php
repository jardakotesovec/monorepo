<?php

namespace Pkp\Core\Review;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as Models;
use Illuminate\Support\Collection;
use Pkp\Core\Decisions\Decisions;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\ReviewAssignmentStatus;
use Pkp\Core\Enums\ReviewRoundStatus;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Decision;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\StageAssignment;
use Pkp\Core\Models\SubmissionFile;

/**
 * Where review rounds stand at this moment.
 *
 *     $progress->of($round);            // ReviewRoundStatus
 *     $progress->ofAll($rounds);        // the same by id, with four queries however many there are
 *
 * The stored status says what was decided. Everything else follows from the
 * reviews, recommendations and files, and some of it from the time that passes.
 * So never show the stored one.
 *
 * Reviews that are loaded already are not read again, so load all of a round or none.
 */
final readonly class ReviewRoundProgress
{
    public function of(ReviewRound $round): ReviewRoundStatus
    {
        return $this->ofAll([$round])[$round->id];
    }

    /**
     * @param  iterable<ReviewRound>  $rounds
     * @return array<int, ReviewRoundStatus> by id of the round
     */
    public function ofAll(iterable $rounds): array
    {
        $rounds = collect($rounds)->keyBy('review_round_id');
        [$waiting, $open] = $rounds
            ->reject(fn (ReviewRound $round) => $round->status?->isFinal() ?? false)
            ->partition(fn (ReviewRound $round) => $round->status?->awaitsRevisions() ?? false);

        $answered = $this->withRevisions($waiting);
        new Models($open->all())->loadMissing(['reviewAssignments' => fn ($reviews) => $reviews->without('settingRows')]);
        $recommenders = $this->recommenders($open);

        return $rounds->map(fn (ReviewRound $round, int $id) => match (true) {
            $round->status?->isFinal() ?? false => $round->status,
            $round->status?->awaitsRevisions() ?? false => $round->status->withRevisions($answered->contains($id)),
            default => $this->ofOpenRound($round, $recommenders->get($id, collect())),
        })->all();
    }

    /**
     * @param  ReviewRound  $round  with its reviews
     * @param  Collection<int, bool>  $recommenders  whether each editor who can only recommend has done so
     */
    private function ofOpenRound(ReviewRound $round, Collection $recommenders): ReviewRoundStatus
    {
        $reviews = $round->reviewAssignments;
        $has = fn (ReviewAssignmentStatus ...$statuses) => $reviews
            ->contains(fn (ReviewAssignment $review) => in_array($review->status(), $statuses, true));
        // Whoever declined does not review.
        $hasNoReviewer = $reviews->every(fn (ReviewAssignment $review) => $review->declined || $review->cancelled);

        return match (true) {
            $recommenders->isNotEmpty() && $recommenders->every(fn (bool $done) => $done) => ReviewRoundStatus::RecommendationsCompleted,
            $recommenders->contains(true) => ReviewRoundStatus::RecommendationsReady,
            // Editors can recommend something without reviews.
            $hasNoReviewer && $reviews->isNotEmpty() && $recommenders->isNotEmpty() => ReviewRoundStatus::PendingRecommendations,
            $hasNoReviewer => $round->status === ReviewRoundStatus::ReturnedToReview && $reviews->isNotEmpty()
                ? ReviewRoundStatus::ReturnedToReview
                : ReviewRoundStatus::PendingReviewers,
            $has(ReviewAssignmentStatus::ResponseOverdue, ReviewAssignmentStatus::ReviewOverdue) => ReviewRoundStatus::ReviewsOverdue,
            $has(ReviewAssignmentStatus::Received, ReviewAssignmentStatus::Viewed) => ReviewRoundStatus::ReviewsReady,
            $has(ReviewAssignmentStatus::AwaitingResponse, ReviewAssignmentStatus::RequestResent, ReviewAssignmentStatus::Accepted) => ReviewRoundStatus::PendingReviews,
            $recommenders->isNotEmpty() => ReviewRoundStatus::PendingRecommendations,
            $round->status === ReviewRoundStatus::ReturnedToReview => ReviewRoundStatus::ReturnedToReview,
            default => ReviewRoundStatus::ReviewsCompleted,
        };
    }

    /**
     * The rounds in which the authors have sent something since they were asked.
     *
     * @param  Collection<int, ReviewRound>  $rounds
     * @return Collection<int, int> ids
     */
    private function withRevisions(Collection $rounds): Collection
    {
        if ($rounds->isEmpty()) {
            return collect();
        }

        $requests = Decision::query()
            ->whereIn('review_round_id', $rounds->keys())
            ->whereIn('decision', app(Decisions::class)->like(DecisionType::RequestRevisions, DecisionType::RequestResubmission))
            ->newestFirst()
            ->get()
            ->unique('review_round_id')
            ->keyBy('review_round_id');

        return SubmissionFile::query()->without('settingRows')
            ->join('review_round_files', 'review_round_files.submission_file_id', 'submission_files.submission_file_id')
            ->whereIn('file_stage', [FileStage::ReviewRevision, FileStage::InternalReviewRevision])
            ->whereIn('review_round_files.review_round_id', $requests->keys())
            ->select(['submission_files.submission_file_id', 'submission_files.file_id', 'created_at', 'updated_at', 'review_round_files.review_round_id'])
            ->withExists(['revisions as is_revised' => fn (Builder $query) => $query->whereColumn('submission_file_revisions.file_id', '<>', 'submission_files.file_id')])
            ->get()
            ->filter(function (SubmissionFile $file) use ($requests) {
                // Somebody can also change only the name of a file, which says nothing about its content.
                $date = $file->getAttribute('is_revised') ? $file->updated_at : $file->created_at;

                return $date >= $requests[$file->getAttribute('review_round_id')]->date_decided;
            })
            ->pluck('review_round_id')
            ->unique()
            ->values();
    }

    /**
     * Editors of the review stage who can only recommend.
     *
     * @param  Collection<int, ReviewRound>  $rounds
     * @return Collection<int, Collection<int, bool>> by round, whether each of them has recommended
     */
    private function recommenders(Collection $rounds): Collection
    {
        $editors = $rounds->isEmpty() ? collect() : StageAssignment::query()
            ->whereIn('submission_id', $rounds->pluck('submission_id'))
            ->where('recommend_only', 1)
            ->whereHas('userGroup', fn (Builder $groups) => $groups->withoutEagerLoads()
                ->whereIn('role_id', [Role::Manager, Role::SectionEditor])
                ->whereHas('stages', fn (Builder $stages) => $stages->where('stage_id', $rounds->first()->stage_id)))
            ->get(['stage_assignment_id', 'submission_id', 'user_id'])
            ->unique(fn (StageAssignment $assignment) => "$assignment->submission_id-$assignment->user_id")
            ->groupBy('submission_id');

        if ($editors->isEmpty()) {
            return collect();
        }

        $recommendations = Decision::query()
            ->whereIn('review_round_id', $rounds->keys())
            ->recommendations()
            ->get(['edit_decision_id', 'review_round_id', 'editor_id'])
            ->groupBy('review_round_id');

        return $rounds->map(fn (ReviewRound $round, int $id) => $editors->get($round->submission_id, collect())
            ->map(fn (StageAssignment $editor) => $recommendations->get($id, collect())->contains('editor_id', $editor->user_id)));
    }
}
