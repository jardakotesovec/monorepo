<?php

namespace App\Submissions;

use App\Enums\ReviewRoundStatus;
use App\Enums\SubmissionStatus;
use App\Enums\WorkflowStage;
use App\Models\ReviewAssignment;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\User;

/**
 * Says to the author how a submission stands and what they have to do.
 * OwnSubmissions loads what is needed.
 */
final readonly class AuthorNotices
{
    public function __construct(private User $user) {}

    /** @return list<EditorialNotice> */
    public function of(Submission $submission): array
    {
        return match (true) {
            $submission->isDraft() => [EditorialNotice::incomplete($submission)],
            $submission->status === SubmissionStatus::Declined => [],
            $submission->stage_id === WorkflowStage::Review && $submission->currentReviewRound !== null => $this->inReview($submission->currentReviewRound),
            $submission->stage_id === WorkflowStage::Copyediting => [EditorialNotice::copyeditedFiles($submission)],
            $submission->status === SubmissionStatus::Scheduled && $submission->currentPublication?->issue !== null => [EditorialNotice::scheduled($submission->currentPublication->issue)],
            default => [],
        };
    }

    /** @return list<EditorialNotice> */
    private function inReview(ReviewRound $round): array
    {
        $reviews = $round->reviewAssignments->reject(fn (ReviewAssignment $review) => $review->declined || $review->cancelled);

        return match (true) {
            $round->status === null => [],
            in_array($round->status, [ReviewRoundStatus::RevisionsRequested, ReviewRoundStatus::ResubmissionRequested], true) => [new EditorialNotice(
                'revisionsRequested',
                __('dashboard.revisionRequested'),
                // They upload the revised files.
                $this->user->accessTo($round->submission)->isAuthor(WorkflowStage::Review),
            )],
            default => [new EditorialNotice('underReview', __('dashboard.reviewUpdateCounts', [
                'reviewsCompletedCount' => $reviews->whereNotNull('date_completed')->count(),
                'reviewsTotalCount' => $reviews->count(),
            ]))],
        };
    }
}
