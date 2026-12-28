<?php

namespace App\Http\Requests\Auth;

use App\Captcha\Captchas;
use Illuminate\Foundation\Http\FormRequest;

final class SignInRequest extends FormRequest
{
    public function rules(Captchas $captchas): array
    {
        return [
            // A username or an email address.
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:1000'],
            'remember' => ['boolean'],
            'source' => ['nullable', 'string'],
            ...$captchas->rules(Captchas::LOGIN, $this),
        ];
    }

    public function attributes(): array
    {
        return ['username' => __('user.usernameOrEmail'), 'password' => __('user.password')];
    }
}
