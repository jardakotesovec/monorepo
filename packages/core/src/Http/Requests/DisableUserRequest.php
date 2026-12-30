<?php

namespace Pkp\Core\Http\Requests;

final class DisableUserRequest extends ApiRequest
{
    public function rules(): array
    {
        // The user sees it when they try to sign in.
        return ['reason' => ['nullable', 'string', 'max:2000']];
    }
}
