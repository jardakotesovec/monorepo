<?php

namespace App\Http\Requests\Payments;

use App\Http\Requests\ApiRequest;
use App\Http\Requests\Concerns\TakesReturnUrl;

/** One article or one issue. */
final class BuyContentRequest extends ApiRequest
{
    use TakesReturnUrl;

    public function rules(): array
    {
        return [
            'submissionId' => ['integer', 'required_without:issueId', 'prohibits:issueId'],
            'issueId' => ['integer', 'required_without:submissionId'],
            ...$this->returnUrlRules(),
        ];
    }
}
