<?php

namespace Pkp\Core\Http\Requests\Review;

use Pkp\Core\Http\Requests\ApiRequest;

final class UpdateReviewCommentRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['isForAuthor' => ['required', 'boolean']];
    }
}
