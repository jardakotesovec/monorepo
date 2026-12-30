<?php

namespace Pkp\Core\Http\Requests;

final class SuggestUsernameRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'givenName' => ['required', 'string', 'max:255'],
            'familyName' => ['nullable', 'string', 'max:255'],
        ];
    }
}
