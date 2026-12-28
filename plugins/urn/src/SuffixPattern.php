<?php

namespace Urn;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Text with the symbols of App\Identifiers\Pattern, and without anything that cannot be in a URN. */
final class SuffixPattern implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^(%[jviYagpx]|[^%\s?#])+$/Du', $value)) {
            $fail('plugins.pubIds.urn.manager.settings.urnSuffixPattern.invalid')->translate();
        }
    }
}
