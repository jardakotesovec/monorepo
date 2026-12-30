<?php

namespace Pkp\Core\Http\Controllers\Api\Review;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Pkp\Core\Actions\Review\ChangeReviewForm;
use Pkp\Core\Http\Requests\OrderRequest;
use Pkp\Core\Http\Requests\Review\SaveReviewFormElementRequest;
use Pkp\Core\Http\Resources\Review\ReviewFormElementResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\ReviewForm;
use Pkp\Core\Models\ReviewFormElement;

/** The questions of a review form. They stay as they are as soon as a reviewer has the form. */
final readonly class ReviewFormElementController
{
    public function __construct(private ChangeReviewForm $change) {}

    public function index(Context $context, ReviewForm $reviewForm): AnonymousResourceCollection
    {
        return ReviewFormElementResource::collection($reviewForm->elements()->get());
    }

    public function store(SaveReviewFormElementRequest $request, Context $context, ReviewForm $reviewForm): JsonResponse
    {
        $element = $this->change->addQuestion($reviewForm, ['included' => true, ...$request->changes()]);

        return new ReviewFormElementResource($element)->response()->setStatusCode(201);
    }

    public function show(Context $context, ReviewForm $reviewForm, ReviewFormElement $element): ReviewFormElementResource
    {
        return new ReviewFormElementResource($element);
    }

    public function update(SaveReviewFormElementRequest $request, Context $context, ReviewForm $reviewForm, ReviewFormElement $element): ReviewFormElementResource
    {
        $this->change->changeQuestion($reviewForm, $element, $request->changes());

        return new ReviewFormElementResource($element);
    }

    public function destroy(Context $context, ReviewForm $reviewForm, ReviewFormElement $element): Response
    {
        $this->change->deleteQuestion($reviewForm, $element);

        return response()->noContent();
    }

    /** Those that are not named come after the others. */
    public function order(OrderRequest $request, Context $context, ReviewForm $reviewForm): Response
    {
        $this->change->orderQuestions($reviewForm, $request->ids());

        return response()->noContent();
    }
}
