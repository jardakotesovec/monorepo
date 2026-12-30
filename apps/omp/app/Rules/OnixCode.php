<?php

namespace App\Rules;

use App\Onix\CodeList;
use App\Onix\CodeLists;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A code of one of the lists of ONIX. One that is discontinued can stay. */
final readonly class OnixCode implements ValidationRule
{
    public function __construct(private CodeList $list) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! app(CodeLists::class)->has($this->list, $value)) {
            $fail('validation.in')->translate();
        }
    }
}
