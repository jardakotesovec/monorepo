<?php

namespace Pkp\Core\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Pkp\Core\Support\Html;

/** HTML with something to read: the empty paragraph that an editor leaves is no text. */
final class HasText implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && Html::text($value) === '') {
            $fail('validation.required')->translate();
        }
    }
}
