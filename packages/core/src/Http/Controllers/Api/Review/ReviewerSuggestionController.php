<?php

namespace Pkp\Core\Http\Controllers\Api\Review;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Pkp\Core\Actions\Review\ChangeReviewerSuggestions;
use Pkp\Core\Http\Requests\Review\SaveReviewerSuggestionRequest;
use Pkp\Core\Http\Resources\Review\ReviewerSuggestionResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\ReviewerSuggestion;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Queries\SuggestedReviewers;

/** The authors propose reviewers with their submission, if the context wants it. */
final readonly class ReviewerSuggestionController
{
    public function __construct(private ChangeReviewerSuggestions $change, private SuggestedReviewers $suggestions) {}

    public function index(Request $request, Context $context, Submission $submission): AnonymousResourceCollection
    {
        return ReviewerSuggestionResource::collection($this->suggestions->of($submission, $request->user()));
    }

    public function store(SaveReviewerSuggestionRequest $request, Context $context, Submission $submission): JsonResponse
    {
        $suggestion = $this->change->add($submission, $request->changes(), $request->user());

        return $this->describe($submission, $suggestion, $request->user())->response()->setStatusCode(201);
    }

    public function show(Request $request, Context $context, Submission $submission, ReviewerSuggestion $reviewerSuggestion): ReviewerSuggestionResource
    {
        return $this->describe($submission, $reviewerSuggestion, $request->user());
    }

    public function update(SaveReviewerSuggestionRequest $request, Context $context, Submission $submission, ReviewerSuggestion $reviewerSuggestion): ReviewerSuggestionResource
    {
        $this->change->update($submission, $reviewerSuggestion, $request->changes());

        return $this->describe($submission, $reviewerSuggestion, $request->user());
    }

    public function destroy(Context $context, Submission $submission, ReviewerSuggestion $reviewerSuggestion): Response
    {
        $this->change->delete($submission, $reviewerSuggestion);

        return response()->noContent();
    }

    private function describe(Submission $submission, ReviewerSuggestion $suggestion, User $reader): ReviewerSuggestionResource
    {
        return $this->suggestions->of($submission, $reader)->firstOrFail(fn (ReviewerSuggestionResource $resource) => $resource->id === $suggestion->id);
    }
}
