<?php

namespace App\Http\Requests\Me;

use App\Http\Requests\ApiRequest;
use App\Rules\UnusedEmail;

final class ChangeEmailRequest extends ApiRequest
{
    use ConfirmsPassword;

    public function rules(): array
    {
        return [
            'currentPassword' => ['required', 'string'],
            'email' => ['bail', 'required', 'string', 'email', 'max:255', new UnusedEmail],
        ];
    }
}
