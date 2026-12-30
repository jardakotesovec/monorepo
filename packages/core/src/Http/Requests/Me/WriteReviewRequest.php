<?php

namespace Pkp\Core\Http\Requests\Me;

use Illuminate\Validation\Validator;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Http\Requests\Concerns\WritesReview;
use Pkp\Core\Models\ReviewAssignment;

/** The reviewer saves the review, or submits it. Only then it has to be complete. */
final class WriteReviewRequest extends ApiRequest
{
    use WritesReview;

    public function rules(): array
    {
        return [
            ...$this->contentRules(),
            // How far the reviewer has come: the request, the guidelines, the review.
            ...$this->isSubmission() ? [] : ['step' => ['integer', 'between:1,3']],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return $this->isSubmission() ? [fn (Validator $validator) => $this->requireComplete($validator)] : [];
    }

    public function step(): ?int
    {
        return $this->has('step') ? $this->integer('step') : null;
    }

    protected function review(): ReviewAssignment
    {
        return $this->route('ownReview');
    }

    private function isSubmission(): bool
    {
        return $this->isMethod('POST');
    }
}
