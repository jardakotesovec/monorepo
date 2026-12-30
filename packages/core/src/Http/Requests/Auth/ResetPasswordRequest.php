<?php

namespace Pkp\Core\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

final class ResetPasswordRequest extends FormRequest
{
    use PasswordMessages;

    public function rules(): array
    {
        return [
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['bail', 'required', 'string', 'confirmed', Password::default()],
        ];
    }

    public function messages(): array
    {
        return $this->passwordMessages();
    }

    public function attributes(): array
    {
        return ['password' => __('user.password')];
    }
}
