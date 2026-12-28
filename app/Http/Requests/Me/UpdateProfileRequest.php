<?php

namespace App\Http\Requests\Me;

use App\Http\Requests\ApiRequest;
use App\Http\Requests\Concerns\DescribesPerson;
use App\Rules\CountryCode;
use Illuminate\Validation\Validator;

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
