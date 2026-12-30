<?php

namespace Pkp\Core\Http\Controllers\Api\Review;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Pkp\Core\Access\SubmissionPermission;
use Pkp\Core\Actions\Review\AskReviewerAgain;
use Pkp\Core\Actions\Review\AssignReviewer;
use Pkp\Core\Actions\Review\ConsiderReview;
use Pkp\Core\Actions\Review\RemindReviewer;
use Pkp\Core\Actions\Review\UpdateReviewAssignment;
use Pkp\Core\Actions\Review\WithdrawReviewer;
use Pkp\Core\Http\Requests\Review\AssignReviewerRequest;
use Pkp\Core\Http\Requests\Review\ListReviewAssignmentsRequest;
use Pkp\Core\Http\Requests\Review\MessageRequest;
use Pkp\Core\Http\Requests\Review\NoticeRequest;
use Pkp\Core\Http\Requests\Review\ResendReviewRequestRequest;
use Pkp\Core\Http\Requests\Review\UpdateReviewAssignmentRequest;
use Pkp\Core\Http\Resources\Review\LetterDraft;
use Pkp\Core\Http\Resources\Review\ReviewAssignmentResource;
use Pkp\Core\Mail\Reviews\MessageToReviewer;
use Pkp\Core\Mail\Reviews\ReviewAcknowledgement;
use Pkp\Core\Mail\Reviews\ReviewCancelled;
use Pkp\Core\Mail\Reviews\ReviewerUnassigned;
use Pkp\Core\Mail\Reviews\ReviewReinstated;
use Pkp\Core\Mail\Reviews\ReviewReminder;
use Pkp\Core\Mail\Reviews\ReviewRequestResent;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

/** The reviewers of a submission, for its editors. What is possible is in `availableActions`. */
final class ReviewAssignmentController
{
    private const array LETTERS = [
        'unassign' => ReviewerUnassigned::class,
        'cancel' => ReviewCancelled::class,
        'reinstate' => ReviewReinstated::class,
        'resend' => ReviewRequestResent::class,
        'remind' => ReviewReminder::class,
        'thank' => ReviewAcknowledgement::class,
        'message' => MessageToReviewer::class,
    ];

    /** All of them, or those of the round `reviewRoundId`. */
    public function index(ListReviewAssignmentsRequest $request, Context $context, Submission $submission): AnonymousResourceCollection
    {
        $reviews = $submission->reviewAssignments()
            ->whereIn('stage_id', $request->user()->accessTo($submission)->stagesWith(SubmissionPermission::ManageReviews))
            ->when($request->validated('reviewRoundId'), fn ($query, $id) => $query->where('review_round_id', $id))
            ->orderBy('stage_id')
            ->orderBy('round')
            ->orderBy('review_id')
            ->get()
            ->each->setRelation('submission', $submission)
            ->loadMissing(ReviewAssignmentResource::RELATIONS);

        return ReviewAssignmentResource::collection($reviews);
    }

    /** Ask a reviewer of the context. What is left out is as in `newAssignment` of the round. */
    public function store(AssignReviewerRequest $request, Context $context, Submission $submission, AssignReviewer $assign): JsonResponse
    {
        $review = $assign->handle(
            $request->round(),
            User::query()->findOrFail($request->integer('reviewerId')),
            $request->conditions(),
            $request->fileIds(),
            $request->user(),
            $request->notice(),
        );

        return $this->describe($review)->response()->setStatusCode(201);
    }

    public function show(Context $context, Submission $submission, ReviewAssignment $reviewAssignment): ReviewAssignmentResource
    {
        return $this->describe($reviewAssignment);
    }

    /** Dates, method, form and files. The reviewer is told about new dates and another method. */
    public function update(UpdateReviewAssignmentRequest $request, Context $context, Submission $submission, ReviewAssignment $reviewAssignment, UpdateReviewAssignment $update): ReviewAssignmentResource
    {
        $update->handle($reviewAssignment, $request->conditions(), $request->fileIds(), $request->user());

        return $this->describe($reviewAssignment);
    }

    /** The text to start with for the email of an action. */
    public function letter(Request $request, Context $context, Submission $submission, ReviewAssignment $reviewAssignment, string $action): JsonResponse
    {
        $mail = self::LETTERS[$action] ?? abort(404);
        $reviewAssignment->load('reviewer', 'recommendation');

        return response()->json(['data' => LetterDraft::of(
            new $mail($reviewAssignment),
            $reviewAssignment->reviewer,
            $request->user(),
            $context,
            // The new dates are part of the same request.
            $action === 'resend' ? ['responseDueDate', 'reviewDueDate'] : [],
        )]);
    }

    /** Take back a request that was not answered. Nothing is left of it. */
    public function unassign(NoticeRequest $request, Context $context, Submission $submission, ReviewAssignment $reviewAssignment, WithdrawReviewer $withdraw): Response
    {
        $withdraw->unassign($reviewAssignment, $request->user(), $request->notice());

        return response()->noContent();
    }

    public function cancel(NoticeRequest $request, Context $context, Submission $submission, ReviewAssignment $reviewAssignment, WithdrawReviewer $withdraw): ReviewAssignmentResource
    {
        $withdraw->cancel($reviewAssignment, $request->user(), $request->notice());

        return $this->describe($reviewAssignment);
    }

    public function reinstate(NoticeRequest $request, Context $context, Submission $submission, ReviewAssignment $reviewAssignment, AskReviewerAgain $ask): ReviewAssignmentResource
    {
        $ask->reinstate($reviewAssignment, $request->user(), $request->notice());

        return $this->describe($reviewAssignment);
    }

    /** Ask somebody who has declined once more. */
    public function resend(ResendReviewRequestRequest $request, Context $context, Submission $submission, ReviewAssignment $reviewAssignment, AskReviewerAgain $ask): ReviewAssignmentResource
    {
        ['date_response_due' => $responseDue, 'date_due' => $reviewDue] = $request->conditions();
        $ask->resend($reviewAssignment, $responseDue, $reviewDue, $request->user(), $request->notice());

        return $this->describe($reviewAssignment);
    }

    public function remind(MessageRequest $request, Context $context, Submission $submission, ReviewAssignment $reviewAssignment, RemindReviewer $remind): ReviewAssignmentResource
    {
        $remind->byEditor($reviewAssignment, $request->user(), $request->notice());

        return $this->describe($reviewAssignment);
    }

    /** `notify: false` only notes that the reviewer was thanked. */
    public function thank(NoticeRequest $request, Context $context, Submission $submission, ReviewAssignment $reviewAssignment, ConsiderReview $consider): ReviewAssignmentResource
    {
        $consider->thank($reviewAssignment, $request->notice(), $request->user());

        return $this->describe($reviewAssignment);
    }

    /** Write to the reviewer about anything. */
    public function message(MessageRequest $request, Context $context, Submission $submission, ReviewAssignment $reviewAssignment): Response
    {
        $request->notice()->send(new MessageToReviewer($reviewAssignment), $reviewAssignment->reviewer);

        return response()->noContent();
    }

    private function describe(ReviewAssignment $review): ReviewAssignmentResource
    {
        return new ReviewAssignmentResource($review->load(ReviewAssignmentResource::RELATIONS));
    }
}
