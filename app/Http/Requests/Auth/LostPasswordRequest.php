<?php

namespace App\Http\Requests\Auth;

use App\Captcha\Captchas;
use Illuminate\Foundation\Http\FormRequest;

final class LostPasswordRequest extends FormRequest
{
    public function rules(Captchas $captchas): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            ...$captchas->rules(Captchas::LOST_PASSWORD, $this),
        ];
    }

    public function attributes(): array
    {
        return ['email' => __('user.login.registeredEmail')];
    }
}
