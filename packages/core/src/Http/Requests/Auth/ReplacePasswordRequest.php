<?php

namespace Pkp\Core\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Pkp\Core\Models\User;

final class ReplacePasswordRequest extends FormRequest
{
    use PasswordMessages;

    public function rules(): array
    {
        return ['password' => ['bail', 'required', 'string', 'confirmed', Password::default()]];
    }

    public function ensureNewPasswordDiffers(User $user): void
    {
        if (Auth::guard('web')->getProvider()->validateCredentials($user, ['password' => $this->input('password')])) {
            throw ValidationException::withMessages(['password' => __('user.profile.form.passwordSameAsOld')]);
        }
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
