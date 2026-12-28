<?php

namespace App\Http\Requests\Review;

use App\Http\Requests\ApiRequest;

final class UpdateReviewCommentRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['isForAuthor' => ['required', 'boolean']];
    }
}
