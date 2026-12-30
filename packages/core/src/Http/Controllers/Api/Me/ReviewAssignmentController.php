<?php

namespace Pkp\Core\Http\Controllers\Api\Me;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Pkp\Core\Actions\Review\AnswerReviewRequest;
use Pkp\Core\Actions\Review\SaveReview;
use Pkp\Core\Actions\Review\SubmitReview;
use Pkp\Core\Enums\OwnReviewView;
use Pkp\Core\Http\Requests\Me\AnswerReviewRequestRequest;
use Pkp\Core\Http\Requests\Me\ListOwnReviewsRequest;
use Pkp\Core\Http\Requests\Me\WriteReviewRequest;
use Pkp\Core\Http\Resources\Review\LetterDraft;
use Pkp\Core\Http\Resources\Review\OwnReviewResource;
use Pkp\Core\Http\Resources\Review\OwnReviewSummaryResource;
use Pkp\Core\Mail\Reviews\ReviewDeclined;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Queries\OwnReviews;

/**
 * The reviews that the signed-in user was asked for.
 *
 * Attachments are sent to …/submissions/{submission}/files with the fileStage
 * `reviewAttachment` and the `reviewAssignmentId`.
 */
final class ReviewAssignmentController
{
    /** One of the lists in `view`, by default what is still to be done. With `submissionId` all of that submission, the newest first. */
    public function index(ListOwnReviewsRequest $request, Context $context): AnonymousResourceCollection
    {
        $reviews = new OwnReviews($request->user(), $context);

        return OwnReviewSummaryResource::collection($reviews->paginate($request->view(), $request->validated('search'), $request->filters(), $request->perPage(), $request->validated('sort'), $request->submissionId()));
    }

    /** The lists that there are, with the number of reviews in each. */
    public function views(Request $request, Context $context): JsonResponse
    {
        $counts = new OwnReviews($request->user(), $context)->counts();

        return response()->json(['data' => array_map(
            fn (OwnReviewView $view) => ['view' => $view->value, 'label' => $view->label(), /** @var int */ 'count' => $counts[$view->value]],
            OwnReviewView::cases(),
        )]);
    }

    public function show(Context $context, ReviewAssignment $ownReview): OwnReviewResource
    {
        return new OwnReviewResource(OwnReviews::describe($ownReview));
    }

    public function accept(AnswerReviewRequestRequest $request, Context $context, ReviewAssignment $ownReview, AnswerReviewRequest $answer): OwnReviewResource
    {
        $answer->handle($ownReview, true, $request->user(), $request->interests());

        return $this->show($context, $ownReview);
    }

    /** The editors get `message`, or the text of the template. */
    public function decline(AnswerReviewRequestRequest $request, Context $context, ReviewAssignment $ownReview, AnswerReviewRequest $answer): OwnReviewResource
    {
        $answer->handle($ownReview, false, $request->user(), $request->interests(), $request->message());

        return $this->show($context, $ownReview);
    }

    /** The text to start with for the message of a refusal. */
    public function declineLetter(Request $request, Context $context, ReviewAssignment $ownReview): JsonResponse
    {
        // The editors who get it know the authors, the reviewer perhaps not.
        return response()->json(['data' => LetterDraft::of(new ReviewDeclined($ownReview), [], $request->user(), $context, ['authors', 'authorsShort'])]);
    }

    /** Save what is there so far. The editors can see it, but are not told. */
    public function save(WriteReviewRequest $request, Context $context, ReviewAssignment $ownReview, SaveReview $save): OwnReviewResource
    {
        $save->handle($ownReview, $request->content(), $request->step());

        return $this->show($context, $ownReview);
    }

    /** Hand the review in. Afterwards only an editor can change it. */
    public function submit(WriteReviewRequest $request, Context $context, ReviewAssignment $ownReview, SubmitReview $submit): OwnReviewResource
    {
        $submit->handle($ownReview, $request->content(), $request->user());

        return $this->show($context, $ownReview);
    }
}
