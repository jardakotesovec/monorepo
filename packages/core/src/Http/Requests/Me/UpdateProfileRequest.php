<?php

namespace Pkp\Core\Http\Requests\Me;

use Illuminate\Validation\Validator;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Http\Requests\Concerns\DescribesPerson;
use Pkp\Core\Rules\CountryCode;

final class UpdateProfileRequest extends ApiRequest
{
    use DescribesPerson;

    public function rules(): array
    {
        return [...$this->personRules(), 'country' => ['filled', new CountryCode]];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [fn (Validator $validator) => $this->requireGivenNames($validator, $this->user())];
    }
}
