<?php

namespace Pkp\Core\Submissions;

use Pkp\Core\Enums\ReviewRoundStatus;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Publications\Release;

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
            $submission->stage_id->isReview() && $submission->currentReviewRound !== null => $this->inReview($submission->currentReviewRound),
            $submission->stage_id === WorkflowStage::Copyediting => [EditorialNotice::copyeditedFiles($submission)],
            $submission->status === SubmissionStatus::Scheduled && $scheduled = app(Release::class)->waitsFor($submission->currentPublication) => [EditorialNotice::scheduled($scheduled)],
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
                $this->user->accessTo($round->submission)->isAuthor($round->stage_id),
            )],
            default => [new EditorialNotice('underReview', __('dashboard.reviewUpdateCounts', [
                'reviewsCompletedCount' => $reviews->whereNotNull('date_completed')->count(),
                'reviewsTotalCount' => $reviews->count(),
            ]))],
        };
    }
}
