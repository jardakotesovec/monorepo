<?php

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A username for a new account: small letters, digits, and single hyphens or underscores between them. */
final class Username implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Capitals do not make another name of it.
        if (is_string($value) && User::query()->whereLogin('username', $value)->exists()) {
            $fail('user.register.form.usernameExists')->translate();
        } elseif (! is_string($value) || ! preg_match('/^[a-z0-9]+([\-_][a-z0-9]+)*$/D', $value)) {
            $fail('user.register.form.usernameAlphaNumeric')->translate();
        } elseif (strlen($value) > 32) {
            $fail('validation.max.string')->translate(['max' => 32]);
        }
    }
}
