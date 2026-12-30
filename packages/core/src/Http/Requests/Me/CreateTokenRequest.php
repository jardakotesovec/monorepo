<?php

namespace Pkp\Core\Http\Requests\Me;

use Pkp\Core\Http\Requests\ApiRequest;

final class CreateTokenRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'expiresAt' => ['nullable', 'date', 'after:now'],
        ];
    }
}
