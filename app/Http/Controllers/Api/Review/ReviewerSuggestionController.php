<?php

namespace App\Http\Controllers\Api\Review;

use App\Actions\Review\ChangeReviewerSuggestions;
use App\Http\Requests\Review\SaveReviewerSuggestionRequest;
use App\Http\Resources\Review\ReviewerSuggestionResource;
use App\Models\Journal;
use App\Models\ReviewerSuggestion;
use App\Models\Submission;
use App\Models\User;
use App\Queries\SuggestedReviewers;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/** The authors propose reviewers with their submission, if the journal wants it. */
final readonly class ReviewerSuggestionController
{
    public function __construct(private ChangeReviewerSuggestions $change, private SuggestedReviewers $suggestions) {}

    public function index(Request $request, Journal $journal, Submission $submission): AnonymousResourceCollection
    {
        return ReviewerSuggestionResource::collection($this->suggestions->of($submission, $request->user()));
    }

    public function store(SaveReviewerSuggestionRequest $request, Journal $journal, Submission $submission): JsonResponse
    {
        $suggestion = $this->change->add($submission, $request->changes(), $request->user());

        return $this->describe($submission, $suggestion, $request->user())->response()->setStatusCode(201);
    }

    public function show(Request $request, Journal $journal, Submission $submission, ReviewerSuggestion $reviewerSuggestion): ReviewerSuggestionResource
    {
        return $this->describe($submission, $reviewerSuggestion, $request->user());
    }

    public function update(SaveReviewerSuggestionRequest $request, Journal $journal, Submission $submission, ReviewerSuggestion $reviewerSuggestion): ReviewerSuggestionResource
    {
        $this->change->update($submission, $reviewerSuggestion, $request->changes());

        return $this->describe($submission, $reviewerSuggestion, $request->user());
    }

    public function destroy(Journal $journal, Submission $submission, ReviewerSuggestion $reviewerSuggestion): Response
    {
        $this->change->delete($submission, $reviewerSuggestion);

        return response()->noContent();
    }

    private function describe(Submission $submission, ReviewerSuggestion $suggestion, User $reader): ReviewerSuggestionResource
    {
        return $this->suggestions->of($submission, $reader)->firstOrFail(fn (ReviewerSuggestionResource $resource) => $resource->id === $suggestion->id);
    }
}
