<?php

namespace App\Rules;

use App\Support\Html;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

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
