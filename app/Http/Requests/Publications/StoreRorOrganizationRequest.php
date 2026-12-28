<?php

namespace App\Http\Requests\Publications;

use App\Http\Requests\ApiRequest;
use App\Rules\RorId;

final class StoreRorOrganizationRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['ror' => ['required', 'string', new RorId]];
    }
}
