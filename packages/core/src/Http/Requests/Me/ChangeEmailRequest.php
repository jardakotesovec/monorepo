<?php

namespace Pkp\Core\Http\Requests\Me;

use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Rules\UnusedEmail;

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
