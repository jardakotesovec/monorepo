<?php

namespace App\Http\Controllers\Api\Review;

use App\Actions\Review\ChangeReviewForm;
use App\Actions\SaveOrder;
use App\Http\Requests\OrderRequest;
use App\Http\Requests\Review\SaveReviewFormRequest;
use App\Http\Resources\Review\ReviewFormResource;
use App\Models\Journal;
use App\Models\ReviewForm;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/** Forms that reviewers fill in instead of writing freely. */
final readonly class ReviewFormController
{
    public function __construct(private ChangeReviewForm $change) {}

    public function index(Journal $journal): AnonymousResourceCollection
    {
        return ReviewFormResource::collection($journal->reviewForms()->withCount($this->reviews())->orderBy('review_form_id')->get()
            ->each->setRelation('journal', $journal));
    }

    /** It comes last. Reviewers can get it when it is active. */
    public function store(SaveReviewFormRequest $request, Journal $journal): JsonResponse
    {
        $form = $journal->reviewForms()->create([
            'is_active' => false,
            ...$request->changes(),
            'seq' => 1 + (float) $journal->reviewForms()->max('seq'),
        ])->refresh();

        return $this->show($journal, $form)->response()->setStatusCode(201);
    }

    public function show(Journal $journal, ReviewForm $reviewForm): ReviewFormResource
    {
        return new ReviewFormResource($reviewForm->loadCount($this->reviews())->setRelation('journal', $journal));
    }

    /** When reviewers have it, only `isActive` can change. */
    public function update(SaveReviewFormRequest $request, Journal $journal, ReviewForm $reviewForm): ReviewFormResource
    {
        $this->change->update($reviewForm, $request->changes());

        return $this->show($journal, $reviewForm);
    }

    public function destroy(Journal $journal, ReviewForm $reviewForm): Response
    {
        $this->change->delete($reviewForm);

        return response()->noContent();
    }

    public function copy(Journal $journal, ReviewForm $reviewForm): JsonResponse
    {
        return $this->show($journal, $this->change->copy($reviewForm->setRelation('journal', $journal)))->response()->setStatusCode(201);
    }

    /** Those that are not named come after the others. */
    public function order(OrderRequest $request, Journal $journal, SaveOrder $save): Response
    {
        $save->handle($journal->reviewForms()->orderBy('review_form_id'), $request->ids());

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
