<?php

namespace App\Http\Requests\Me;

use App\Http\Requests\ApiRequest;

final class ConfirmPasswordRequest extends ApiRequest
{
    use ConfirmsPassword;

    public function rules(): array
    {
        return ['currentPassword' => ['required', 'string']];
    }
}
