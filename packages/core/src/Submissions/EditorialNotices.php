<?php

namespace Pkp\Core\Submissions;

use Illuminate\Support\Facades\Gate;
use Pkp\Core\Access\SubmissionPermission;
use Pkp\Core\Enums\ReviewRoundStatus as Round;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\StageAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Publications\Release;
use Pkp\Core\Review\AuthorResponseRules;

/**
 * Says what has to be done next with a submission, from the point of view of
 * one member of the editorial team. EditorialSubmissions loads what is needed.
 */
final readonly class EditorialNotices
{
    public function __construct(private User $user) {}

    /** @return list<EditorialNotice> the most important one first */
    public function of(Submission $submission): array
    {
        $access = $this->user->accessTo($submission);

        // Managers see all submissions, but have no say in these.
        if (! $access->isAssignedAs(Role::Manager, Role::SectionEditor, Role::Assistant)) {
            if ($access->isAuthor()) {
                return [new EditorialNotice('ownSubmission', __('dashboard.ownSubmission'))];
            }

            if ($access->isReviewer()) {
                return [new EditorialNotice('ownReview', __('dashboard.ownReview'))];
            }
        }

        return match (true) {
            $submission->status === SubmissionStatus::Declined => [$this->declined($submission->stage_id)],
            $submission->isDraft() => [EditorialNotice::incomplete($submission)],
            $submission->stage_id === WorkflowStage::first() && $missing = $this->inSubmission($submission) => $missing,
            $submission->stage_id->isReview() && $submission->currentReviewRound !== null => [
                ...$this->inReview($submission, $submission->currentReviewRound),
                ...$this->authorResponse($submission->currentReviewRound),
            ],
            $submission->stage_id === WorkflowStage::Copyediting => [EditorialNotice::copyeditedFiles($submission)],
            $submission->status === SubmissionStatus::Scheduled && $scheduled = app(Release::class)->waitsFor($submission->currentPublication) => [EditorialNotice::scheduled($scheduled)],
            default => [],
        };
    }

    /** @return list<EditorialNotice> */
    private function inSubmission(Submission $submission): array
    {
        return $submission->stageAssignments->contains(fn (StageAssignment $assignment) => $assignment->userGroup->role_id->decides())
            ? []
            : [new EditorialNotice('assignEditor', __('submission.list.assignEditor'), Gate::allows('create', [StageAssignment::class, $submission]))];
    }

    /** @return list<EditorialNotice> */
    private function inReview(Submission $submission, ReviewRound $round): array
    {
        $editors = $submission->stageAssignments->filter(fn (StageAssignment $assignment) => $assignment->userGroup->role_id->decides());
        $recommenders = $editors->where('recommend_only', true);
        $onlyRecommends = $recommenders->contains('user_id', $this->user->id)
            && ! $this->user->accessTo($submission)->has(SubmissionPermission::Decide, $round->stage_id);

        if ($onlyRecommends && $submission->getAttribute('has_recommended')) {
            return [new EditorialNotice('recommendationMade', __('editor.submission.roundStatus.recommendationMadeByYou'))];
        }

        $status = match (true) {
            // Others look after the reviews until they have recommended something. Only a manager who is no editor
            // here is still asked for reviewers.
            ! $onlyRecommends && $recommenders->isNotEmpty() && $this->user->accessTo($submission)->has(SubmissionPermission::Decide, $round->stage_id)
                && in_array($round->status, [
                    Round::PendingReviews, Round::ReviewsReady, Round::ReviewsCompleted, Round::ReviewsOverdue, Round::ReturnedToReview,
                    ...$editors->contains('user_id', $this->user->id) ? [Round::PendingReviewers] : [],
                ], true) => Round::PendingRecommendations,
            // What the other recommending editors do is the business of those who decide.
            $onlyRecommends && in_array($round->status, [Round::PendingRecommendations, Round::RecommendationsReady, Round::RecommendationsCompleted], true) => AuthorResponseRules::isReady($round) ? Round::ReviewsCompleted : Round::PendingReviews,
            default => $round->status,
        };

        return match ($status) {
            Round::PendingReviewers => [new EditorialNotice('assignReviewers', __('dashboard.assignReviewers'), Gate::allows('manageReviews', $round))],
            Round::RevisionsRequested => [new EditorialNotice('revisionsRequested', __('dashboard.revisionRequestedFromAuthor'))],
            Round::ResubmissionRequested => [new EditorialNotice('resubmissionRequested', __('dashboard.revisionsRequestedFromAuthorNextRound'))],
            Round::RevisionsSubmitted => [new EditorialNotice('revisionsSubmitted', __('submission.list.revisionsSubmitted'))],
            Round::ResubmissionSubmitted => [
                new EditorialNotice('revisionsSubmitted', __('submission.list.revisionsSubmitted')),
                new EditorialNotice('newReviewRound', __('dashboard.newReviewRoundToBeCreated')),
            ],
            Round::PendingRecommendations => [new EditorialNotice('pendingRecommendations', __('dashboard.recommendOnly.pendingRecommendations'))],
            Round::RecommendationsReady => [new EditorialNotice('recommendationsReady', __('dashboard.recommendOnly.recommendationsReady'))],
            Round::RecommendationsCompleted => [new EditorialNotice('recommendationsCompleted', __('dashboard.recommendOnly.recommendationsCompleted'))],
            Round::Declined => [$this->declined($round->stage_id)],
            default => $this->reviews($submission->context->num_reviews_per_submission, $round, $status),
        };
    }

    /** @return list<EditorialNotice> nothing as long as there are reviews to wait for */
    private function reviews(int $required, ReviewRound $round, ?Round $status): array
    {
        return match (true) {
            $required > 0 => AuthorResponseRules::confirmedReviews($round) >= $required
                ? [new EditorialNotice('enoughReviews', __('dashboard.minimumReviewsConfirmedDecisionNeeded'))]
                : [],
            $status === Round::ReviewsCompleted => [new EditorialNotice('reviewsCompleted', __('editor.submission.roundStatus.reviewsCompleted'))],
            default => [],
        };
    }

    /** @return list<EditorialNotice> until an editor has confirmed it */
    private function authorResponse(ReviewRound $round): array
    {
        $response = $round->authorResponse;

        return $response === null || $response->isConfirmed() || Gate::denies('manageAuthorResponse', $round)
            ? []
            : [new EditorialNotice('authorResponse', __('editor.submission.roundStatus.authorResponseSubmitted', ['userFullName' => $response->user->name()]))];
    }

    private function declined(WorkflowStage $stage): EditorialNotice
    {
        return new EditorialNotice('declined', __('dashboard.declinedDuringStage', ['stageName' => $stage->label()]));
    }
}
