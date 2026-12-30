<?php

namespace Pkp\Core\Http\Requests\Concerns;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Pkp\Core\Enums\ReviewFormElementType;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewerRecommendation;
use Pkp\Core\Models\ReviewFormElement;
use Pkp\Core\Review\CompetingInterests;
use Pkp\Core\Review\ReviewContent;
use Pkp\Core\Support\CurrentContext;

/**
 * For requests with the text of a review: `commentForAuthor` and
 * `commentForEditor`, or `answers` by id of the question if it has a form.
 * An answer is a text, the value of the chosen option or a list of values.
 */
trait WritesReview
{
    abstract protected function review(): ReviewAssignment;

    public function content(): ReviewContent
    {
        $sent = $this->validated();
        $comments = [];

        foreach (['commentForAuthor' => 'forAuthor', 'commentForEditor' => 'forEditor'] as $name => $for) {
            if (array_key_exists($name, $sent)) {
                $comments[$for] = $sent[$name];
            }
        }

        return new ReviewContent(
            $comments,
            $this->answers(),
            array_key_exists('recommendationId', $sent) ? [$this->nullableId($sent['recommendationId'])] : null,
            array_key_exists('competingInterests', $sent) ? new CompetingInterests($sent['competingInterests']) : null,
        );
    }

    /** @return array<string, list<mixed>> */
    protected function contentRules(): array
    {
        $hasForm = $this->review()->review_form_id !== null;

        return [
            'commentForAuthor' => [Rule::prohibitedIf($hasForm), 'nullable', 'string'],
            'commentForEditor' => [Rule::prohibitedIf($hasForm), 'nullable', 'string'],
            // By id of the question.
            'answers' => [Rule::prohibitedIf(! $hasForm), Rule::array($this->questions()->keys()->all())],
            ...$this->questions()->mapWithKeys($this->answerRules(...)),
            'recommendationId' => ['nullable', 'integer', Rule::exists(ReviewerRecommendation::class, 'reviewer_recommendation_id')
                ->where('context_id', app(CurrentContext::class)->id())
                ->where(fn (Builder $query) => $query->where('status', 1)->orWhere('reviewer_recommendation_id', $this->review()->reviewer_recommendation_id))],
            // An empty one means that there are none.
            'competingInterests' => ['nullable', 'string'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        // E.g. one that was switched off in the meantime.
        return ['recommendationId.exists' => __('reviewer.submission.reviewFormResponse.form.recommendationRequired')];
    }

    /** Is there everything that has to be there, together with what was saved before? */
    protected function requireComplete(Validator $validator): void
    {
        if ($validator->errors()->isNotEmpty()) {
            return;
        }

        $review = $this->review()->loadMissing('formResponses');
        $answers = $this->answers() + $review->formResponses->pluck('response_value', 'review_form_element_id')->all();

        foreach ($this->questions()->where('required', true) as $question) {
            if (blank($answers[$question->id] ?? null)) {
                $validator->errors()->add("answers.$question->id", __('reviewer.submission.reviewFormResponse.form.responseRequired'));
            }
        }

        $recommendation = $this->has('recommendationId') ? $this->input('recommendationId') : $review->reviewer_recommendation_id;

        if ($recommendation === null && $this->route('context')->reviewerRecommendations()->active()->exists()) {
            $validator->errors()->add('recommendationId', __('reviewer.submission.reviewFormResponse.form.recommendationRequired'));
        }
    }

    /** @return array<string, list<mixed>> */
    private function answerRules(ReviewFormElement $question): array
    {
        $name = "answers.$question->id";
        $values = Rule::in(array_keys($question->options()));

        return match ($question->element_type) {
            ReviewFormElementType::Checkboxes => [$name => ['nullable', 'array', 'list'], "$name.*" => ['integer', 'distinct', $values]],
            ReviewFormElementType::RadioButtons, ReviewFormElementType::Dropdown => [$name => ['nullable', 'integer', $values]],
            default => [$name => ['nullable', 'string']],
        };
    }

    /** @return array<int, string|int|list<int>|null> by id of the question */
    private function answers(): array
    {
        $answers = $this->input('answers') ?? [];

        return $this->questions()->intersectByKeys($answers)->map(fn (ReviewFormElement $question) => match ($question->element_type) {
            ReviewFormElementType::Checkboxes => array_map(intval(...), $answers[$question->id] ?? []),
            ReviewFormElementType::RadioButtons, ReviewFormElementType::Dropdown => $this->nullableId($answers[$question->id]),
            default => $answers[$question->id],
        })->all();
    }

    private function nullableId(mixed $value): ?int
    {
        return $value === null ? null : (int) $value;
    }

    /** @return Collection<int, ReviewFormElement> by id */
    private function questions(): Collection
    {
        return once(fn () => ($this->review()->reviewForm->elements ?? collect())->toBase()->keyBy('review_form_element_id'));
    }
}
