<?php

namespace Pkp\Core\Captcha;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\Request;

/** Says the same for a missing answer as for a wrong one: that is what somebody without JavaScript gets. */
final class IsSolved implements ValidationRule
{
    /** Laravel then asks it about an empty field too. */
    public bool $implicit = true;

    public function __construct(private readonly Captcha $captcha, private readonly Request $request) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '' || ! $this->captcha->isSolved($value, $this->request)) {
            $fail('common.captcha.error.missing-input-response')->translate();
        }
    }
}
