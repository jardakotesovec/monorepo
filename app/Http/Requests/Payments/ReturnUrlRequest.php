<?php

namespace App\Http\Requests\Payments;

use App\Http\Requests\ApiRequest;
use App\Http\Requests\Concerns\TakesReturnUrl;

final class ReturnUrlRequest extends ApiRequest
{
    use TakesReturnUrl;

    public function rules(): array
    {
        return $this->returnUrlRules();
    }
}
