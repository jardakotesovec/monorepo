<?php

namespace App\Http\Requests\Me;

use App\Http\Requests\ApiRequest;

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
