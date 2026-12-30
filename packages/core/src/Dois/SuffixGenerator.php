<?php

namespace Pkp\Core\Dois;

use Pkp\Core\Identifiers\MissingPart;
use Pkp\Core\Identifiers\Pattern;
use Pkp\Core\Models\Model;
use Pkp\Core\Rules\DoiName;

/** The part of a DOI after the prefix of the context. */
final class SuffixGenerator
{
    /** Without letters that are easily mistaken for digits. */
    private const string ALPHABET = '0123456789abcdefghjkmnpqrstvwxyz';

    /**
     * Eight characters: a random number in base 32 (Crockford) and two digits
     * that show typing mistakes.
     */
    public function random(): string
    {
        $number = random_int(1, 32 ** 6 - 1);
        $text = '';

        for ($rest = $number; $rest > 0; $rest = intdiv($rest, 32)) {
            $text = self::ALPHABET[$rest % 32].$text;
        }

        return str_pad($text, 6, '0', STR_PAD_LEFT).str_pad((string) (98 - ($number * 100) % 97), 2, '0', STR_PAD_LEFT);
    }

    /** From the pattern of the context, e.g. "%j.%a". */
    public function fromPattern(string $pattern, Model $item, DoiSettings $settings): string
    {
        try {
            $suffix = Pattern::fill($pattern, $item, $settings->context);
        } catch (MissingPart $missing) {
            throw $missing->reason === null
                ? new CannotCreateDoi('value_missing', __('doi.editor.missingParts')." ($missing->symbol)")
                : new CannotCreateDoi($missing->reason, $missing->getMessage());
        }

        if ($suffix === '' || ! preg_match('/^['.DoiName::CHARACTERS.']+$/D', $suffix)) {
            throw new CannotCreateDoi('invalid_characters', __('doi.editor.doiSuffixInvalidCharacters'));
        }

        return $suffix;
    }
}
