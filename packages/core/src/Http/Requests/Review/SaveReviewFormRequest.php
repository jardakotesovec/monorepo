<?php

namespace Pkp\Core\Http\Requests\Review;

use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Models\ReviewForm;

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
