<?php

namespace Pkp\Core\Http\Requests\Review;

use Illuminate\Validation\Validator;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Http\Requests\Concerns\WritesReview;
use Pkp\Core\Models\ReviewAssignment;

/** An editor corrects a review, or hands it in for the reviewer. */
final class EditReviewRequest extends ApiRequest
{
    use WritesReview;

    public function rules(): array
    {
        return $this->contentRules();
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [fn (Validator $validator) => $this->requireComplete($validator)];
    }

    protected function review(): ReviewAssignment
    {
        return $this->route('reviewAssignment');
    }
}
