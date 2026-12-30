<?php

namespace Pkp\Core\Http\Requests\Me;

use Illuminate\Validation\Rules\Password;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Http\Requests\Auth\PasswordMessages;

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
