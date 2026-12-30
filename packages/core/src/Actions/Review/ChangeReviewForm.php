<?php

namespace Pkp\Core\Actions\Review;

use Closure;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\SaveOrder;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewForm;
use Pkp\Core\Models\ReviewFormElement;

/** Changes to a review form, which are possible until it is used. Answers would not fit to other questions. */
final readonly class ChangeReviewForm
{
    public function __construct(private SaveOrder $order) {}

    /** @param array<string, mixed> $changes title, description, is_active */
    public function update(ReviewForm $form, array $changes): void
    {
        $form->patch($changes);
        // Whether it can be chosen for new reviews does not matter to those that have it.
        $texts = array_keys(Arr::except($changes, 'is_active'));

        $texts !== [] && $form->isDirty($texts)
            ? $this->unlessInUse($form, fn () => $form->save())
            : $form->save();
    }

    /** @param array<string, mixed> $attributes */
    public function addQuestion(ReviewForm $form, array $attributes): ReviewFormElement
    {
        return $this->unlessInUse($form, fn () => $form->elements()->create([...$attributes, 'seq' => 1 + (float) $form->elements()->max('seq')])->refresh());
    }

    /** @param array<string, mixed> $changes */
    public function changeQuestion(ReviewForm $form, ReviewFormElement $question, array $changes): void
    {
        $this->unlessInUse($form, fn () => $question->patch($changes)->save());
    }

    public function deleteQuestion(ReviewForm $form, ReviewFormElement $question): void
    {
        $this->unlessInUse($form, fn () => $question->delete());
    }

    /** @param list<int> $ids */
    public function orderQuestions(ReviewForm $form, array $ids): void
    {
        $this->unlessInUse($form, fn () => $this->order->handle($form->elements(), $ids));
    }

    public function delete(ReviewForm $form): void
    {
        $this->unlessInUse($form, function () use ($form) {
            // Those who declined have written nothing.
            ReviewAssignment::query()->where('review_form_id', $form->id)->update(['review_form_id' => null]);
            $form->delete();
        });
    }

    /** With all questions, but nobody can choose it yet. */
    public function copy(ReviewForm $form): ReviewForm
    {
        return DB::transaction(function () use ($form) {
            $copy = $form->context->reviewForms()->create([
                'seq' => 1 + (float) $form->context->reviewForms()->max('seq'),
                'is_active' => false,
                'title' => $form->title->all(),
                'description' => $form->description->all(),
            ]);

            foreach ($form->elements()->get() as $question) {
                $copy->elements()->create([
                    ...$question->only(['seq', 'element_type', 'required', 'included']),
                    'question' => $question->question->all(),
                    'description' => $question->description->all(),
                    'possible_responses' => $question->possible_responses->all(),
                ]);
            }

            return $copy->refresh();
        });
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $change
     * @return T
     */
    private function unlessInUse(ReviewForm $form, Closure $change): mixed
    {
        return DB::transaction(function () use ($form, $change) {
            // Nobody can be asked to review with this form until this is done.
            ReviewForm::lockRow($form->id);

            if ($form->isInUse()) {
                throw new StateConflict('form_in_use', __('manager.reviewForms.inUse'));
            }

            return $change();
        });
    }
}
