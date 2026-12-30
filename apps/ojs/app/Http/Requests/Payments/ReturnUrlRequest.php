<?php

namespace App\Http\Requests\Payments;

use App\Http\Requests\Payments\Concerns\TakesReturnUrl;
use Pkp\Core\Http\Requests\ApiRequest;

final class ReturnUrlRequest extends ApiRequest
{
    use TakesReturnUrl;

    public function rules(): array
    {
        return $this->returnUrlRules();
    }
}
