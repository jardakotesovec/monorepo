<?php

namespace Pkp\Core\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** An ORCID iD as a URL, e.g. https://orcid.org/0000-0002-1825-0097. */
final class Orcid implements ValidationRule
{
    /** The iD as it is stored, from any of the ways in which older data has it: without https or only the number. */
    public static function normalize(?string $orcid): ?string
    {
        return $orcid === null ? null : preg_replace('~^(?:https?://)?(?:www\.)?(?:orcid\.org/)?(?=\d{4}-)~i', 'https://orcid.org/', trim($orcid), 1);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)
            || ! preg_match('#^https://(?:sandbox\.)?orcid\.org/(\d{4}-\d{4}-\d{4}-\d{3}[\dX])$#D', $value, $matches)
            || ! $this->hasValidCheckDigit(str_replace('-', '', $matches[1]))) {
            $fail('user.orcid.orcidInvalid')->translate();
        }
    }

    /** ISO 7064 MOD 11-2 */
    private function hasValidCheckDigit(string $digits): bool
    {
        $total = 0;

        for ($i = 0; $i < 15; $i++) {
            $total = ($total + (int) $digits[$i]) * 2;
        }

        $check = (12 - $total % 11) % 11;

        return $digits[15] === ($check === 10 ? 'X' : (string) $check);
    }
}
