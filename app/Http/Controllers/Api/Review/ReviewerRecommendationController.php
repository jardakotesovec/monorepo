<?php

namespace App\Http\Controllers\Api\Review;

use App\Exceptions\StateConflict;
use App\Http\Requests\Review\SaveReviewerRecommendationRequest;
use App\Http\Resources\Review\ReviewerRecommendationResource;
use App\Models\Journal;
use App\Models\ReviewerRecommendation;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/** What reviewers can recommend to the editors, in the words of the journal. */
final class ReviewerRecommendationController
{
    public function index(Journal $journal): AnonymousResourceCollection
    {
        return ReviewerRecommendationResource::collection($journal->reviewerRecommendations()->withExists('reviewAssignments')->orderBy('reviewer_recommendation_id')->get()
            ->each->setRelation('journal', $journal));
    }

    public function store(SaveReviewerRecommendationRequest $request, Journal $journal): JsonResponse
    {
        $recommendation = $journal->reviewerRecommendations()->create(['status' => true, ...$request->changes()])->refresh();

        return $this->show($journal, $recommendation)->response()->setStatusCode(201);
    }

    public function show(Journal $journal, ReviewerRecommendation $reviewerRecommendation): ReviewerRecommendationResource
    {
        return new ReviewerRecommendationResource($reviewerRecommendation->loadExists('reviewAssignments')->setRelation('journal', $journal));
    }

    /** When a reviewer has given it, only `isActive` can change. */
    public function update(SaveReviewerRecommendationRequest $request, Journal $journal, ReviewerRecommendation $reviewerRecommendation): ReviewerRecommendationResource
    {
        $reviewerRecommendation->patch($request->changes());
        $meaning = array_keys(Arr::except($request->changes(), 'status'));

        $meaning !== [] && $reviewerRecommendation->isDirty($meaning)
            ? $this->unlessInUse($reviewerRecommendation, fn () => $reviewerRecommendation->save())
            : $reviewerRecommendation->save();

        return $this->show($journal, $reviewerRecommendation);
    }

    public function destroy(Journal $journal, ReviewerRecommendation $reviewerRecommendation): Response
    {
        $this->unlessInUse($reviewerRecommendation, fn () => $reviewerRecommendation->delete());

        return response()->noContent();
    }

    private function unlessInUse(ReviewerRecommendation $recommendation, Closure $change): void
    {
        DB::transaction(function () use ($recommendation, $change) {
            // Nobody can give it until this is done.
            ReviewerRecommendation::lockRow($recommendation->id);

            if ($recommendation->isInUse()) {
                throw new StateConflict('recommendation_in_use', __('manager.reviewerRecommendations.inUse'));
            }

            $change();
        });
    }
}
