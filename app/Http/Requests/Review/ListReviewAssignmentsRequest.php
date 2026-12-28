<?php

namespace App\Http\Requests\Review;

use App\Http\Requests\ApiRequest;
use App\Models\ReviewRound;
use Illuminate\Validation\Rule;

final class ListReviewAssignmentsRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'reviewRoundId' => ['integer', Rule::exists(ReviewRound::class, 'review_round_id')->where('submission_id', $this->route('submission')->id)],
        ];
    }
}
