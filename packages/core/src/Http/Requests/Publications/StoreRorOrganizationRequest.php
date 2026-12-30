<?php

namespace Pkp\Core\Http\Requests\Publications;

use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Rules\RorId;

final class StoreRorOrganizationRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['ror' => ['required', 'string', new RorId]];
    }
}
