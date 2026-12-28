<?php

namespace App\Http\Controllers\Api\Review;

use App\Actions\Review\ChangeReviewForm;
use App\Http\Requests\OrderRequest;
use App\Http\Requests\Review\SaveReviewFormElementRequest;
use App\Http\Resources\Review\ReviewFormElementResource;
use App\Models\Journal;
use App\Models\ReviewForm;
use App\Models\ReviewFormElement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/** The questions of a review form. They stay as they are as soon as a reviewer has the form. */
final readonly class ReviewFormElementController
{
    public function __construct(private ChangeReviewForm $change) {}

    public function index(Journal $journal, ReviewForm $reviewForm): AnonymousResourceCollection
    {
        return ReviewFormElementResource::collection($reviewForm->elements()->get());
    }

    public function store(SaveReviewFormElementRequest $request, Journal $journal, ReviewForm $reviewForm): JsonResponse
    {
        $element = $this->change->addQuestion($reviewForm, ['included' => true, ...$request->changes()]);

        return new ReviewFormElementResource($element)->response()->setStatusCode(201);
    }

    public function show(Journal $journal, ReviewForm $reviewForm, ReviewFormElement $element): ReviewFormElementResource
    {
        return new ReviewFormElementResource($element);
    }

    public function update(SaveReviewFormElementRequest $request, Journal $journal, ReviewForm $reviewForm, ReviewFormElement $element): ReviewFormElementResource
    {
        $this->change->changeQuestion($reviewForm, $element, $request->changes());

        return new ReviewFormElementResource($element);
    }

    public function destroy(Journal $journal, ReviewForm $reviewForm, ReviewFormElement $element): Response
    {
        $this->change->deleteQuestion($reviewForm, $element);

        return response()->noContent();
    }

    /** Those that are not named come after the others. */
    public function order(OrderRequest $request, Journal $journal, ReviewForm $reviewForm): Response
    {
        $this->change->orderQuestions($reviewForm, $request->ids());

        return response()->noContent();
    }
}
