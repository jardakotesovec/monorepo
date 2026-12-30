<?php

namespace Pkp\Core\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Pkp\Core\Models\User;

/** An email address that no other account has. */
final readonly class UnusedEmail implements ValidationRule
{
    public function __construct(private ?User $except = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $user = is_string($value) ? User::findByEmail($value) : null;

        if ($user !== null && ! $user->is($this->except)) {
            $fail('user.register.form.emailExists')->translate();
        }
    }
}
