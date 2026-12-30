<?php

namespace Pkp\Core\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A language code as used by Weblate, e.g. en, fr_CA, sr@latin or zh_Hans. */
final class LocaleCode implements ValidationRule
{
    public const string PATTERN = '[A-Za-z]{2,4}(?:[_-](?:[A-Za-z]{4,5}|[0-9]{4}))?(?:[_-](?:[A-Za-z]{2}|[0-9]{3}))?(?:@[a-z]{2,30})?';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^'.self::PATTERN.'$/D', $value)) {
            $fail('validator.locale')->translate();
        }
    }
}
