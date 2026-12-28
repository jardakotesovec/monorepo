<?php

namespace App\Http\Resources\Submissions;

use App\Http\Resources\Resource;
use App\Models\ReviewAssignment;
use App\Models\Submission;
use App\Submissions\AuthorNotices;
use App\Submissions\EditorialNotice;
use Illuminate\Http\Request;

/**
 * A submission in the list of its author. OwnSubmissions loads what is needed.
 *
 * @mixin Submission
 */
final class OwnSubmissionResource extends Resource
{
    protected array $abilities = ['view', 'update', 'delete', 'viewWorkflow'];

    public function toArray(Request $request): array
    {
        $notices = new AuthorNotices($request->user())->of($this->resource);
        $isUnderReview = array_any($notices, fn (EditorialNotice $notice) => $notice->code === 'underReview');

        return [
            ...SubmissionSummaryResource::describe($this->resource),
            'notices' => $notices,
            // Who has written an open review that the author can read now.
            'openReviews' => $isUnderReview ? $this->currentReviewRound->releasedReviews->map(fn (ReviewAssignment $review) => [
                'id' => $review->id,
                'reviewMethod' => $this->enum($review->review_method),
                'reviewer' => ['id' => $review->reviewer->id, 'name' => $review->reviewer->name(), 'initials' => $review->reviewer->initials()],
            ])->values() : [],
            ...$this->can(),
        ];
    }
}
