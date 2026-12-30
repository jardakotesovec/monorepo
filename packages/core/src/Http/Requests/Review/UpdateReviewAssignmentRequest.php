<?php

namespace Pkp\Core\Http\Requests\Review;

use Illuminate\Validation\Validator;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Http\Requests\Concerns\DescribesReviewConditions;

final class UpdateReviewAssignmentRequest extends ApiRequest
{
    use DescribesReviewConditions;

    public function rules(): array
    {
        $review = $this->route('reviewAssignment');

        return $this->conditionRules($review->reviewRound, $review->review_form_id);
    }

    /** @return list<callable> */
    public function after(): array
    {
        $review = $this->route('reviewAssignment');

        return [fn (Validator $validator) => $this->requireDatesInOrder($validator, [
            'responseDueDate' => $review->date_response_due, 'dueDate' => $review->date_due,
        ])];
    }
}
