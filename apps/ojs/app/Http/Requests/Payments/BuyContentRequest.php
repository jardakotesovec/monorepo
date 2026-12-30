<?php

namespace App\Http\Requests\Payments;

use App\Http\Requests\Payments\Concerns\TakesReturnUrl;
use Pkp\Core\Http\Requests\ApiRequest;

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
