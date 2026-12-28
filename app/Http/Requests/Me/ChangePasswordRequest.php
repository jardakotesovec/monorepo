<?php

namespace App\Http\Requests\Me;

use App\Http\Requests\ApiRequest;
use App\Http\Requests\Auth\PasswordMessages;
use Illuminate\Validation\Rules\Password;

final class ChangePasswordRequest extends ApiRequest
{
    use ConfirmsPassword;
    use PasswordMessages;

    public function rules(): array
    {
        return [
            'currentPassword' => ['required', 'string'],
            'password' => ['required', 'string', 'different:currentPassword', Password::default()],
        ];
    }

    public function messages(): array
    {
        return [...$this->passwordMessages(), 'password.different' => __('user.profile.form.passwordSameAsOld')];
    }
}
