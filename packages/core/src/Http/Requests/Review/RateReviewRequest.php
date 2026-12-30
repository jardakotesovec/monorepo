<?php

namespace Pkp\Core\Http\Requests\Review;

use Pkp\Core\Http\Requests\ApiRequest;

final class RateReviewRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['rating' => ['present', 'nullable', 'integer', 'between:1,5']];
    }
}
