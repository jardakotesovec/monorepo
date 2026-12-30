<?php

namespace Pkp\Core\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Pkp\Core\Models\User;

/** A username for a new account: small letters, digits, and single hyphens or underscores between them. */
final readonly class Username implements ValidationRule
{
    /** @param bool $isFirst that of the administrator, before there is a table with accounts */
    public function __construct(private bool $isFirst = false) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Capitals do not make another name of it.
        if (! $this->isFirst && is_string($value) && User::query()->whereLogin('username', $value)->exists()) {
            $fail('user.register.form.usernameExists')->translate();
        } elseif (! is_string($value) || ! preg_match('/^[a-z0-9]+([\-_][a-z0-9]+)*$/D', $value)) {
            $fail('user.register.form.usernameAlphaNumeric')->translate();
        } elseif (strlen($value) > 32) {
            $fail('validation.max.string')->translate(['max' => 32]);
        }
    }
}
