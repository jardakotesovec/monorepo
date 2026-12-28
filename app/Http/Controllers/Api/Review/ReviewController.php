<?php

namespace App\Http\Controllers\Api\Review;

use App\Actions\Review\AnswerReviewRequest;
use App\Actions\Review\ConsiderReview;
use App\Actions\Review\EditReview;
use App\Exceptions\StateConflict;
use App\Http\Requests\Review\EditReviewRequest;
use App\Http\Requests\Review\ExportReviewRequest;
use App\Http\Requests\Review\LogResponseRequest;
use App\Http\Requests\Review\RateReviewRequest;
use App\Http\Requests\Review\UpdateReviewCommentRequest;
use App\Http\Resources\Review\ReleasedReviewResource;
use App\Http\Resources\Review\ReviewAssignmentResource;
use App\Http\Resources\Review\ReviewContentResource;
use App\Jobs\DepositOrcidReview;
use App\Models\Journal;
use App\Models\ReviewAssignment;
use App\Models\ReviewComment;
use App\Models\Submission;
use App\Queries\ReleasedReviews;
use App\Review\ReviewAction;
use App\Review\ReviewExport;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/** What the reviewers of a submission say, and what its editors make of it. */
final class ReviewController
{
    /** The reviews that the authors can read. */
    public function released(Journal $journal, Submission $submission): AnonymousResourceCollection
    {
        return ReleasedReviewResource::collection(ReleasedReviews::of($submission));
    }

    /** For editors, also while the reviewer is still working on it. */
    public function show(Journal $journal, Submission $submission, ReviewAssignment $reviewAssignment): ReviewContentResource
    {
        return new ReviewContentResource($reviewAssignment->load(ReviewContentResource::RELATIONS));
    }

    /** Correct the review. One that was not submitted is submitted with it. */
    public function update(EditReviewRequest $request, Journal $journal, Submission $submission, ReviewAssignment $reviewAssignment, EditReview $edit): ReviewContentResource
    {
        $edit->handle($reviewAssignment, $request->content(), $request->user());

        return $this->show($journal, $submission, $reviewAssignment);
    }

    /** Whether the authors can read a comment. */
    public function updateComment(UpdateReviewCommentRequest $request, Journal $journal, Submission $submission, ReviewAssignment $reviewAssignment, ReviewComment $comment): ReviewContentResource
    {
        ReviewAction::Export->assertPossible($reviewAssignment);
        $comment->update(['viewable' => $request->boolean('isForAuthor')]);

        return $this->show($journal, $submission, $reviewAssignment);
    }

    /** Accept or decline the request in the name of the reviewer. */
    public function respond(LogResponseRequest $request, Journal $journal, Submission $submission, ReviewAssignment $reviewAssignment, AnswerReviewRequest $answer): ReviewAssignmentResource
    {
        $answer->handle($reviewAssignment, $request->boolean('isAccepted'), $request->user());

        return $this->describe($reviewAssignment);
    }

    /** An editor has opened the review. */
    public function markAsViewed(Journal $journal, Submission $submission, ReviewAssignment $reviewAssignment, ConsiderReview $consider): ReviewAssignmentResource
    {
        $consider->markAsViewed($reviewAssignment);

        return $this->describe($reviewAssignment);
    }

    /** The review counts. Open reviews can be read by the authors from now on. */
    public function confirm(Request $request, Journal $journal, Submission $submission, ReviewAssignment $reviewAssignment, ConsiderReview $consider): ReviewAssignmentResource
    {
        $consider->confirm($reviewAssignment, $request->user());

        return $this->describe($reviewAssignment);
    }

    public function revertConfirmation(Request $request, Journal $journal, Submission $submission, ReviewAssignment $reviewAssignment, ConsiderReview $consider): ReviewAssignmentResource
    {
        $consider->revertConfirmation($reviewAssignment, $request->user());

        return $this->describe($reviewAssignment);
    }

    /** Adds the review to the ORCID record of the reviewer, or brings it up to date there. What came of it is in the history of the submission. */
    public function sendToOrcid(Journal $journal, Submission $submission, ReviewAssignment $reviewAssignment): Response
    {
        if (! ReviewAction::SendToOrcid->isPossible($reviewAssignment)) {
            throw new StateConflict('orcid_not_possible', __('orcid.deposit.notPossible'));
        }

        DepositOrcidReview::dispatch($reviewAssignment->id, isWanted: true);

        return response()->noContent(202);
    }

    /** From 1 to 5, for the editors only. */
    public function rate(RateReviewRequest $request, Journal $journal, Submission $submission, ReviewAssignment $reviewAssignment, ConsiderReview $consider): ReviewAssignmentResource
    {
        $consider->rate($reviewAssignment, $request->validated('rating') === null ? null : $request->integer('rating'));

        return $this->describe($reviewAssignment);
    }

    /** The review as a file: XML for other systems, HTML to read and print. */
    public function export(ExportReviewRequest $request, Journal $journal, Submission $submission, ReviewAssignment $reviewAssignment): Response
    {
        ReviewAction::Export->assertPossible($reviewAssignment);
        $export = new ReviewExport($reviewAssignment->load(ReviewExport::RELATIONS), $request->boolean('forAuthor'));

        return match ($request->validated('format')) {
            'xml' => $this->download($export->xml(), 'application/xml', "review-$reviewAssignment->id.xml"),
            'pdf' => $this->download($export->pdf(), 'application/pdf', "review-$reviewAssignment->id.pdf"),
            default => $this->download($export->html(), 'text/html; charset=UTF-8', "review-$reviewAssignment->id.html"),
        };
    }

    private function describe(ReviewAssignment $review): ReviewAssignmentResource
    {
        return new ReviewAssignmentResource($review->load(ReviewAssignmentResource::RELATIONS));
    }

    private function download(string $content, string $type, string $name): Response
    {
        return response($content, headers: [
            'Content-Type' => $type,
            // Never shown on this site: the text comes from somebody else.
            'Content-Disposition' => "attachment; filename=\"$name\"",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
