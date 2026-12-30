<?php

namespace Pkp\Core\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Pkp\Core\Captcha\Captchas;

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
