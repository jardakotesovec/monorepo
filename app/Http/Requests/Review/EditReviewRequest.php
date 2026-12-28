<?php

namespace App\Http\Requests\Review;

use App\Http\Requests\ApiRequest;
use App\Http\Requests\Concerns\WritesReview;
use App\Models\ReviewAssignment;
use Illuminate\Validation\Validator;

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
