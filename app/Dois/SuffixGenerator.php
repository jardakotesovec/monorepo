<?php

namespace App\Dois;

use App\Identifiers\MissingPart;
use App\Identifiers\Pattern;
use App\Models\Galley;
use App\Models\Issue;
use App\Models\Publication;
use App\Models\ReviewAssignment;
use App\Rules\DoiSuffixPattern;

/** The part of a DOI after the prefix of the journal. */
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

    /** From the pattern of the journal, e.g. "%j.v%vi%i.%a". */
    public function fromPattern(string $pattern, Publication|Galley|Issue|ReviewAssignment $item, DoiSettings $settings): string
    {
        try {
            $suffix = Pattern::fill($pattern, $item, $settings->journal);
        } catch (MissingPart $missing) {
            throw $missing->needsIssue
                ? new CannotCreateDoi('issue_missing', __('doi.editor.missingIssue'))
                : new CannotCreateDoi('value_missing', __('doi.editor.missingParts')." ($missing->symbol)");
        }

        if ($suffix === '' || ! preg_match('/^['.DoiSuffixPattern::CHARACTERS.']+$/D', $suffix)) {
            throw new CannotCreateDoi('invalid_characters', __('doi.editor.doiSuffixInvalidCharacters'));
        }

        return $suffix;
    }
}
