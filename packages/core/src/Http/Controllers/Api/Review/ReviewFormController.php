<?php

namespace Pkp\Core\Http\Controllers\Api\Review;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Pkp\Core\Actions\Review\ChangeReviewForm;
use Pkp\Core\Actions\SaveOrder;
use Pkp\Core\Http\Requests\OrderRequest;
use Pkp\Core\Http\Requests\Review\SaveReviewFormRequest;
use Pkp\Core\Http\Resources\Review\ReviewFormResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\ReviewForm;

/** Forms that reviewers fill in instead of writing freely. */
final readonly class ReviewFormController
{
    public function __construct(private ChangeReviewForm $change) {}

    public function index(Context $context): AnonymousResourceCollection
    {
        return ReviewFormResource::collection($context->reviewForms()->withCount($this->reviews())->orderBy('review_form_id')->get()
            ->each->setRelation('context', $context));
    }

    /** It comes last. Reviewers can get it when it is active. */
    public function store(SaveReviewFormRequest $request, Context $context): JsonResponse
    {
        $form = $context->reviewForms()->create([
            'is_active' => false,
            ...$request->changes(),
            'seq' => 1 + (float) $context->reviewForms()->max('seq'),
        ])->refresh();

        return $this->show($context, $form)->response()->setStatusCode(201);
    }

    public function show(Context $context, ReviewForm $reviewForm): ReviewFormResource
    {
        return new ReviewFormResource($reviewForm->loadCount($this->reviews())->setRelation('context', $context));
    }

    /** When reviewers have it, only `isActive` can change. */
    public function update(SaveReviewFormRequest $request, Context $context, ReviewForm $reviewForm): ReviewFormResource
    {
        $this->change->update($reviewForm, $request->changes());

        return $this->show($context, $reviewForm);
    }

    public function destroy(Context $context, ReviewForm $reviewForm): Response
    {
        $this->change->delete($reviewForm);

        return response()->noContent();
    }

    public function copy(Context $context, ReviewForm $reviewForm): JsonResponse
    {
        return $this->show($context, $this->change->copy($reviewForm->setRelation('context', $context)))->response()->setStatusCode(201);
    }

    /** Those that are not named come after the others. */
    public function order(OrderRequest $request, Context $context, SaveOrder $save): Response
    {
        $save->handle($context->reviewForms()->orderBy('review_form_id'), $request->ids());

        return response()->noContent();
    }

    /** @return array<string, callable> */
    private function reviews(): array
    {
        return [
            'reviewAssignments as open_reviews' => fn ($reviews) => $reviews->where('declined', 0)->whereNull('date_completed'),
            'reviewAssignments as completed_reviews' => fn ($reviews) => $reviews->where('declined', 0)->whereNotNull('date_completed'),
        ];
    }
}
