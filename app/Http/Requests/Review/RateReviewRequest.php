<?php

namespace App\Http\Requests\Review;

use App\Http\Requests\ApiRequest;

final class RateReviewRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['rating' => ['present', 'nullable', 'integer', 'between:1,5']];
    }
}
