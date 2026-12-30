<?php

namespace Pkp\Core\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Pkp\Core\Captcha\Captchas;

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
