<?php

namespace Urn;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** "urn:" and a namespace, e.g. "urn:nbn:de:0000-". */
final class Prefix implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^urn:[a-zA-Z0-9-]+:\S*$/D', $value)) {
            $fail('plugins.pubIds.urn.manager.settings.form.urnPrefixPattern')->translate();
        }
    }
}
