<?php

namespace Pkp\Core\Http\Controllers\Api\Review;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Http\Requests\Review\SaveReviewerRecommendationRequest;
use Pkp\Core\Http\Resources\Review\ReviewerRecommendationResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\ReviewerRecommendation;

/** What reviewers can recommend to the editors, in the words of the context. */
final class ReviewerRecommendationController
{
    public function index(Context $context): AnonymousResourceCollection
    {
        return ReviewerRecommendationResource::collection($context->reviewerRecommendations()->withExists('reviewAssignments')->orderBy('reviewer_recommendation_id')->get()
            ->each->setRelation('context', $context));
    }

    public function store(SaveReviewerRecommendationRequest $request, Context $context): JsonResponse
    {
        $recommendation = $context->reviewerRecommendations()->create(['status' => true, ...$request->changes()])->refresh();

        return $this->show($context, $recommendation)->response()->setStatusCode(201);
    }

    public function show(Context $context, ReviewerRecommendation $reviewerRecommendation): ReviewerRecommendationResource
    {
        return new ReviewerRecommendationResource($reviewerRecommendation->loadExists('reviewAssignments')->setRelation('context', $context));
    }

    /** When a reviewer has given it, only `isActive` can change. */
    public function update(SaveReviewerRecommendationRequest $request, Context $context, ReviewerRecommendation $reviewerRecommendation): ReviewerRecommendationResource
    {
        $reviewerRecommendation->patch($request->changes());
        $meaning = array_keys(Arr::except($request->changes(), 'status'));

        $meaning !== [] && $reviewerRecommendation->isDirty($meaning)
            ? $this->unlessInUse($reviewerRecommendation, fn () => $reviewerRecommendation->save())
            : $reviewerRecommendation->save();

        return $this->show($context, $reviewerRecommendation);
    }

    public function destroy(Context $context, ReviewerRecommendation $reviewerRecommendation): Response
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
