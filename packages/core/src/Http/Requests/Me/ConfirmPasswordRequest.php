<?php

namespace Pkp\Core\Http\Requests\Me;

use Pkp\Core\Http\Requests\ApiRequest;

final class ConfirmPasswordRequest extends ApiRequest
{
    use ConfirmsPassword;

    public function rules(): array
    {
        return ['currentPassword' => ['required', 'string']];
    }
}
