<?php

namespace App\Http\Controllers\Api\Me;

use App\Actions\Review\AnswerReviewRequest;
use App\Actions\Review\SaveReview;
use App\Actions\Review\SubmitReview;
use App\Enums\OwnReviewView;
use App\Http\Requests\Me\AnswerReviewRequestRequest;
use App\Http\Requests\Me\ListOwnReviewsRequest;
use App\Http\Requests\Me\WriteReviewRequest;
use App\Http\Resources\Review\LetterDraft;
use App\Http\Resources\Review\OwnReviewResource;
use App\Http\Resources\Review\OwnReviewSummaryResource;
use App\Mail\Reviews\ReviewDeclined;
use App\Models\Journal;
use App\Models\ReviewAssignment;
use App\Queries\OwnReviews;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The reviews that the signed-in user was asked for.
 *
 * Attachments are sent to …/submissions/{submission}/files with the fileStage
 * `reviewAttachment` and the `reviewAssignmentId`.
 */
final class ReviewAssignmentController
{
    /** One of the lists in `view`, by default what is still to be done. With `submissionId` all of that submission, the newest first. */
    public function index(ListOwnReviewsRequest $request, Journal $journal): AnonymousResourceCollection
    {
        $reviews = new OwnReviews($request->user(), $journal);

        return OwnReviewSummaryResource::collection($reviews->paginate($request->view(), $request->validated('search'), $request->filters(), $request->perPage(), $request->validated('sort'), $request->submissionId()));
    }

    /** The lists that there are, with the number of reviews in each. */
    public function views(Request $request, Journal $journal): JsonResponse
    {
        $counts = new OwnReviews($request->user(), $journal)->counts();

        return response()->json(['data' => array_map(
            fn (OwnReviewView $view) => ['view' => $view->value, 'label' => $view->label(), /** @var int */ 'count' => $counts[$view->value]],
            OwnReviewView::cases(),
        )]);
    }

    public function show(Journal $journal, ReviewAssignment $ownReview): OwnReviewResource
    {
        return new OwnReviewResource(OwnReviews::describe($ownReview));
    }

    public function accept(AnswerReviewRequestRequest $request, Journal $journal, ReviewAssignment $ownReview, AnswerReviewRequest $answer): OwnReviewResource
    {
        $answer->handle($ownReview, true, $request->user(), $request->interests());

        return $this->show($journal, $ownReview);
    }

    /** The editors get `message`, or the text of the template. */
    public function decline(AnswerReviewRequestRequest $request, Journal $journal, ReviewAssignment $ownReview, AnswerReviewRequest $answer): OwnReviewResource
    {
        $answer->handle($ownReview, false, $request->user(), $request->interests(), $request->message());

        return $this->show($journal, $ownReview);
    }

    /** The text to start with for the message of a refusal. */
    public function declineLetter(Request $request, Journal $journal, ReviewAssignment $ownReview): JsonResponse
    {
        // The editors who get it know the authors, the reviewer perhaps not.
        return response()->json(['data' => LetterDraft::of(new ReviewDeclined($ownReview), [], $request->user(), $journal, ['authors', 'authorsShort'])]);
    }

    /** Save what is there so far. The editors can see it, but are not told. */
    public function save(WriteReviewRequest $request, Journal $journal, ReviewAssignment $ownReview, SaveReview $save): OwnReviewResource
    {
        $save->handle($ownReview, $request->content(), $request->step());

        return $this->show($journal, $ownReview);
    }

    /** Hand the review in. Afterwards only an editor can change it. */
    public function submit(WriteReviewRequest $request, Journal $journal, ReviewAssignment $ownReview, SubmitReview $submit): OwnReviewResource
    {
        $submit->handle($ownReview, $request->content(), $request->user());

        return $this->show($journal, $ownReview);
    }
}
