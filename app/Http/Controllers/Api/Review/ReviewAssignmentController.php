<?php

namespace App\Http\Controllers\Api\Review;

use App\Actions\Review\AskReviewerAgain;
use App\Actions\Review\AssignReviewer;
use App\Actions\Review\ConsiderReview;
use App\Actions\Review\RemindReviewer;
use App\Actions\Review\UpdateReviewAssignment;
use App\Actions\Review\WithdrawReviewer;
use App\Http\Requests\Review\AssignReviewerRequest;
use App\Http\Requests\Review\ListReviewAssignmentsRequest;
use App\Http\Requests\Review\MessageRequest;
use App\Http\Requests\Review\NoticeRequest;
use App\Http\Requests\Review\ResendReviewRequestRequest;
use App\Http\Requests\Review\UpdateReviewAssignmentRequest;
use App\Http\Resources\Review\LetterDraft;
use App\Http\Resources\Review\ReviewAssignmentResource;
use App\Mail\Reviews\MessageToReviewer;
use App\Mail\Reviews\ReviewAcknowledgement;
use App\Mail\Reviews\ReviewCancelled;
use App\Mail\Reviews\ReviewerUnassigned;
use App\Mail\Reviews\ReviewReinstated;
use App\Mail\Reviews\ReviewReminder;
use App\Mail\Reviews\ReviewRequestResent;
use App\Models\Journal;
use App\Models\ReviewAssignment;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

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
    public function index(ListReviewAssignmentsRequest $request, Journal $journal, Submission $submission): AnonymousResourceCollection
    {
        $reviews = $submission->reviewAssignments()
            ->when($request->validated('reviewRoundId'), fn ($query, $id) => $query->where('review_round_id', $id))
            ->orderBy('round')
            ->orderBy('review_id')
            ->get()
            ->each->setRelation('submission', $submission)
            ->loadMissing(ReviewAssignmentResource::RELATIONS);

        return ReviewAssignmentResource::collection($reviews);
    }

    /** Ask a reviewer of the journal. What is left out is as in `newAssignment` of the round. */
    public function store(AssignReviewerRequest $request, Journal $journal, Submission $submission, AssignReviewer $assign): JsonResponse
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

    public function show(Journal $journal, Submission $submission, ReviewAssignment $reviewAssignment): ReviewAssignmentResource
    {
        return $this->describe($reviewAssignment);
    }

    /** Dates, method, form and files. The reviewer is told about new dates and another method. */
    public function update(UpdateReviewAssignmentRequest $request, Journal $journal, Submission $submission, ReviewAssignment $reviewAssignment, UpdateReviewAssignment $update): ReviewAssignmentResource
    {
        $update->handle($reviewAssignment, $request->conditions(), $request->fileIds(), $request->user());

        return $this->describe($reviewAssignment);
    }

    /** The text to start with for the email of an action. */
    public function letter(Request $request, Journal $journal, Submission $submission, ReviewAssignment $reviewAssignment, string $action): JsonResponse
    {
        $mail = self::LETTERS[$action] ?? abort(404);
        $reviewAssignment->load('reviewer', 'recommendation');

        return response()->json(['data' => LetterDraft::of(
            new $mail($reviewAssignment),
            $reviewAssignment->reviewer,
            $request->user(),
            $journal,
            // The new dates are part of the same request.
            $action === 'resend' ? ['responseDueDate', 'reviewDueDate'] : [],
        )]);
    }

    /** Take back a request that was not answered. Nothing is left of it. */
    public function unassign(NoticeRequest $request, Journal $journal, Submission $submission, ReviewAssignment $reviewAssignment, WithdrawReviewer $withdraw): Response
    {
        $withdraw->unassign($reviewAssignment, $request->user(), $request->notice());

        return response()->noContent();
    }

    public function cancel(NoticeRequest $request, Journal $journal, Submission $submission, ReviewAssignment $reviewAssignment, WithdrawReviewer $withdraw): ReviewAssignmentResource
    {
        $withdraw->cancel($reviewAssignment, $request->user(), $request->notice());

        return $this->describe($reviewAssignment);
    }

    public function reinstate(NoticeRequest $request, Journal $journal, Submission $submission, ReviewAssignment $reviewAssignment, AskReviewerAgain $ask): ReviewAssignmentResource
    {
        $ask->reinstate($reviewAssignment, $request->user(), $request->notice());

        return $this->describe($reviewAssignment);
    }

    /** Ask somebody who has declined once more. */
    public function resend(ResendReviewRequestRequest $request, Journal $journal, Submission $submission, ReviewAssignment $reviewAssignment, AskReviewerAgain $ask): ReviewAssignmentResource
    {
        ['date_response_due' => $responseDue, 'date_due' => $reviewDue] = $request->conditions();
        $ask->resend($reviewAssignment, $responseDue, $reviewDue, $request->user(), $request->notice());

        return $this->describe($reviewAssignment);
    }

    public function remind(MessageRequest $request, Journal $journal, Submission $submission, ReviewAssignment $reviewAssignment, RemindReviewer $remind): ReviewAssignmentResource
    {
        $remind->byEditor($reviewAssignment, $request->user(), $request->notice());

        return $this->describe($reviewAssignment);
    }

    /** `notify: false` only notes that the reviewer was thanked. */
    public function thank(NoticeRequest $request, Journal $journal, Submission $submission, ReviewAssignment $reviewAssignment, ConsiderReview $consider): ReviewAssignmentResource
    {
        $consider->thank($reviewAssignment, $request->notice(), $request->user());

        return $this->describe($reviewAssignment);
    }

    /** Write to the reviewer about anything. */
    public function message(MessageRequest $request, Journal $journal, Submission $submission, ReviewAssignment $reviewAssignment): Response
    {
        $request->notice()->send(new MessageToReviewer($reviewAssignment), $reviewAssignment->reviewer);

        return response()->noContent();
    }

    private function describe(ReviewAssignment $review): ReviewAssignmentResource
    {
        return new ReviewAssignmentResource($review->load(ReviewAssignmentResource::RELATIONS));
    }
}
