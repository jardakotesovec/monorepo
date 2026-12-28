<?php

namespace App\Http\Requests\Review;

use App\Http\Requests\ApiRequest;
use App\Models\ReviewForm;

final class SaveReviewFormRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            ...$this->fieldRules(ReviewForm::class),
            'isActive' => ['boolean'],
        ];
    }
}
