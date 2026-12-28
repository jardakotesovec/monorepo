<?php

namespace App\Http\Controllers\Api\Review;

use App\Actions\Review\AddReviewer;
use App\Http\Requests\Review\AddReviewerRequest;
use App\Http\Requests\Review\ListReviewerCandidatesRequest;
use App\Http\Requests\SuggestUsernameRequest;
use App\Http\Resources\Review\ReviewerCandidateResource;
use App\Models\Journal;
use App\Models\Submission;
use App\Queries\ReviewerCandidates;
use App\Queries\UsernameSuggestion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** People who can be asked to review a submission. */
final class ReviewerCandidateController
{
    /** With what is known of their earlier reviews. Those who reviewed the round before come first. */
    public function index(ListReviewerCandidatesRequest $request, Journal $journal, Submission $submission): AnonymousResourceCollection
    {
        $candidates = new ReviewerCandidates($submission->setRelation('journal', $journal), $request->round(), $request->input('pool') !== 'others');

        return ReviewerCandidateResource::collection($candidates->paginate(
            $request->validated('search'),
            $request->user()->can('manageUsers', $journal),
            $request->statistics(),
            $request->perPage(),
        ));
    }

    /**
     * Make somebody a reviewer: somebody with an account (`userId`), or a new
     * person, who gets an email about the account unless `notify` is false. It does not assign them.
     */
    public function store(AddReviewerRequest $request, Journal $journal, Submission $submission, AddReviewer $add): JsonResponse
    {
        $account = $request->account();
        $reviewer = $account
            ? $add->fromAccount($account, $request->userGroup())
            : $add->withNewAccount($request->changes(), $journal, $request->userGroup(), $request->user(), $request->boolean('notify', true));

        $candidates = new ReviewerCandidates($submission->setRelation('journal', $journal), $request->round());

        return new ReviewerCandidateResource($candidates->find($reviewer))->response()->setStatusCode(201);
    }

    /** One that is still free, for a new person. */
    public function username(SuggestUsernameRequest $request, Journal $journal, Submission $submission): JsonResponse
    {
        return response()->json(['data' => [
            'username' => UsernameSuggestion::for($request->validated('givenName'), $request->validated('familyName')),
        ]]);
    }
}
