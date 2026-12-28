<?php

namespace App\Http\Requests\Review;

use App\Http\Requests\ApiRequest;

final class ExportReviewRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'format' => ['required', 'in:xml,html,pdf'],
            // Without the name of an anonymous reviewer and what is meant for the editors only.
            'forAuthor' => ['boolean'],
        ];
    }
}
