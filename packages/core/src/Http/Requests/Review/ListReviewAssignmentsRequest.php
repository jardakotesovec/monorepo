<?php

namespace Pkp\Core\Http\Requests\Review;

use Illuminate\Validation\Rule;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Models\ReviewRound;

final class ListReviewAssignmentsRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'reviewRoundId' => ['integer', Rule::exists(ReviewRound::class, 'review_round_id')->where('submission_id', $this->route('submission')->id)],
        ];
    }
}
