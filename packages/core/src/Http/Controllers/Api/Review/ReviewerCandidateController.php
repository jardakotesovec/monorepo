<?php

namespace Pkp\Core\Http\Controllers\Api\Review;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Pkp\Core\Actions\Review\AddReviewer;
use Pkp\Core\Http\Requests\Review\AddReviewerRequest;
use Pkp\Core\Http\Requests\Review\ListReviewerCandidatesRequest;
use Pkp\Core\Http\Requests\SuggestUsernameRequest;
use Pkp\Core\Http\Resources\Review\ReviewerCandidateResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Submission;
use Pkp\Core\Queries\ReviewerCandidates;
use Pkp\Core\Queries\UsernameSuggestion;

/** People who can be asked to review a submission. */
final class ReviewerCandidateController
{
    /** With what is known of their earlier reviews. Those who reviewed the round before come first. */
    public function index(ListReviewerCandidatesRequest $request, Context $context, Submission $submission): AnonymousResourceCollection
    {
        $candidates = new ReviewerCandidates($submission->setRelation('context', $context), $request->round(), $request->input('pool') !== 'others');

        return ReviewerCandidateResource::collection($candidates->paginate(
            $request->validated('search'),
            $request->user()->can('manageUsers', $context),
            $request->statistics(),
            $request->perPage(),
        ));
    }

    /**
     * Make somebody a reviewer: somebody with an account (`userId`), or a new
     * person, who gets an email about the account unless `notify` is false. It does not assign them.
     */
    public function store(AddReviewerRequest $request, Context $context, Submission $submission, AddReviewer $add): JsonResponse
    {
        $account = $request->account();
        $reviewer = $account
            ? $add->fromAccount($account, $request->userGroup())
            : $add->withNewAccount($request->changes(), $context, $request->userGroup(), $request->user(), $request->boolean('notify', true));

        $candidates = new ReviewerCandidates($submission->setRelation('context', $context), $request->round());

        return new ReviewerCandidateResource($candidates->find($reviewer))->response()->setStatusCode(201);
    }

    /** One that is still free, for a new person. */
    public function username(SuggestUsernameRequest $request, Context $context, Submission $submission): JsonResponse
    {
        return response()->json(['data' => [
            'username' => UsernameSuggestion::for($request->validated('givenName'), $request->validated('familyName')),
        ]]);
    }
}
