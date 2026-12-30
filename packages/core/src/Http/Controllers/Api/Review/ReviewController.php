<?php

namespace Pkp\Core\Http\Controllers\Api\Review;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Pkp\Core\Actions\Review\AnswerReviewRequest;
use Pkp\Core\Actions\Review\ConsiderReview;
use Pkp\Core\Actions\Review\EditReview;
use Pkp\Core\Events\OrcidDepositRequested;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Http\Requests\Review\EditReviewRequest;
use Pkp\Core\Http\Requests\Review\LogResponseRequest;
use Pkp\Core\Http\Requests\Review\RateReviewRequest;
use Pkp\Core\Http\Requests\Review\UpdateReviewCommentRequest;
use Pkp\Core\Http\Resources\Review\ReleasedReviewResource;
use Pkp\Core\Http\Resources\Review\ReviewAssignmentResource;
use Pkp\Core\Http\Resources\Review\ReviewContentResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewComment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Queries\ReleasedReviews;
use Pkp\Core\Review\ReviewAction;

/** What the reviewers of a submission say, and what its editors make of it. */
final class ReviewController
{
    /** The reviews that the authors can read. */
    public function released(Context $context, Submission $submission): AnonymousResourceCollection
    {
        return ReleasedReviewResource::collection(ReleasedReviews::of($submission));
    }

    /** For editors, also while the reviewer is still working on it. */
    public function show(Context $context, Submission $submission, ReviewAssignment $reviewAssignment): ReviewContentResource
    {
        return new ReviewContentResource($reviewAssignment->load(ReviewContentResource::RELATIONS));
    }

    /** Correct the review. One that was not submitted is submitted with it. */
    public function update(EditReviewRequest $request, Context $context, Submission $submission, ReviewAssignment $reviewAssignment, EditReview $edit): ReviewContentResource
    {
        $edit->handle($reviewAssignment, $request->content(), $request->user());

        return $this->show($context, $submission, $reviewAssignment);
    }

    /** Whether the authors can read a comment. */
    public function updateComment(UpdateReviewCommentRequest $request, Context $context, Submission $submission, ReviewAssignment $reviewAssignment, ReviewComment $comment): ReviewContentResource
    {
        ReviewAction::Export->assertPossible($reviewAssignment);
        $comment->update(['viewable' => $request->boolean('isForAuthor')]);

        return $this->show($context, $submission, $reviewAssignment);
    }

    /** Accept or decline the request in the name of the reviewer. */
    public function respond(LogResponseRequest $request, Context $context, Submission $submission, ReviewAssignment $reviewAssignment, AnswerReviewRequest $answer): ReviewAssignmentResource
    {
        $answer->handle($reviewAssignment, $request->boolean('isAccepted'), $request->user());

        return $this->describe($reviewAssignment);
    }

    /** An editor has opened the review. */
    public function markAsViewed(Context $context, Submission $submission, ReviewAssignment $reviewAssignment, ConsiderReview $consider): ReviewAssignmentResource
    {
        $consider->markAsViewed($reviewAssignment);

        return $this->describe($reviewAssignment);
    }

    /** The review counts. Open reviews can be read by the authors from now on. */
    public function confirm(Request $request, Context $context, Submission $submission, ReviewAssignment $reviewAssignment, ConsiderReview $consider): ReviewAssignmentResource
    {
        $consider->confirm($reviewAssignment, $request->user());

        return $this->describe($reviewAssignment);
    }

    public function revertConfirmation(Request $request, Context $context, Submission $submission, ReviewAssignment $reviewAssignment, ConsiderReview $consider): ReviewAssignmentResource
    {
        $consider->revertConfirmation($reviewAssignment, $request->user());

        return $this->describe($reviewAssignment);
    }

    /** Adds the review to the ORCID record of the reviewer, or brings it up to date there. What came of it is in the history of the submission. */
    public function sendToOrcid(Context $context, Submission $submission, ReviewAssignment $reviewAssignment): Response
    {
        if (! ReviewAction::SendToOrcid->isPossible($reviewAssignment)) {
            throw new StateConflict('orcid_not_possible', __('orcid.deposit.notPossible'));
        }

        OrcidDepositRequested::dispatch($reviewAssignment, isWanted: true);

        return response()->noContent(202);
    }

    /** From 1 to 5, for the editors only. */
    public function rate(RateReviewRequest $request, Context $context, Submission $submission, ReviewAssignment $reviewAssignment, ConsiderReview $consider): ReviewAssignmentResource
    {
        $consider->rate($reviewAssignment, $request->validated('rating') === null ? null : $request->integer('rating'));

        return $this->describe($reviewAssignment);
    }

    private function describe(ReviewAssignment $review): ReviewAssignmentResource
    {
        return new ReviewAssignmentResource($review->load(ReviewAssignmentResource::RELATIONS));
    }
}
