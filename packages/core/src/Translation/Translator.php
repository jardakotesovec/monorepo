<?php

namespace Pkp\Core\Translation;

use Illuminate\Translation\Translator as BaseTranslator;
use Pkp\Core\Localization\Languages;

/**
 * Looks up .po messages in the fallback languages too, as most translations are
 * incomplete, and fills the `{$name}` placeholders that the .po files use.
 *
 * What the framework says about wrong input, `validation.*`, comes from the
 * messages `validator.*` of the community where there is one: they are in the
 * language of the user, and most do not name the property of the API.
 */
final class Translator extends BaseTranslator
{
    /** One message is enough for a value that is not among the possible ones. */
    private const array NOT_POSSIBLE = ['validation.in', 'validation.not_in', 'validation.exists', 'validation.enum'];

    public function get($key, array $replace = [], $locale = null, $fallback = true)
    {
        $locale = $locale ?: $this->locale;

        if (in_array($key, self::NOT_POSSIBLE, true)) {
            $key = 'validation.invalidOption';
        }

        foreach ($fallback ? $this->localeArray($locale) : [$locale] as $candidate) {
            $this->load('*', '*', $candidate);

            if (isset($this->loaded['*']['*'][$candidate][$key])) {
                $line = $this->loaded['*']['*'][$candidate][$key];

                return Languages::isRightToLeft($locale) && ! Languages::isRightToLeft($candidate)
                    ? $this->amongTextsFromTheRight($line, $replace)
                    : $this->makeReplacements($line, $replace);
            }

            if ($line = $this->validationMessage($key, $candidate)) {
                return $this->makeReplacements($line, $replace);
            }
        }

        return parent::get($key, $replace, $locale, $fallback);
    }

    /**
     * An English message in an Arabic page has its full stop or its number on the wrong side,
     * and the parts of an Arabic date in it change places, unless characters nobody sees mark them.
     */
    private function amongTextsFromTheRight(string $line, array $replace): string
    {
        $line = $this->makeReplacements($line, array_map(
            fn (mixed $value) => preg_match('/[\x{0590}-\x{08FF}]/u', (string) $value) ? "\u{2068}$value\u{2069}" : $value,
            $replace,
        ));

        return preg_match('/^\P{L}|[.!?:]$/uD', $line) ? "\u{2066}$line\u{2069}" : $line;
    }

    /** With the placeholders of the framework: the validator fills them in itself. */
    private function validationMessage(string $key, string $locale): ?string
    {
        $line = str_starts_with($key, 'validation.')
            ? $this->loaded['*']['*'][$locale]['validator.'.substr($key, strlen('validation.'))] ?? null
            : null;

        return $line === null ? null : preg_replace('/\{\$(\w+)\}/', ':$1', $line);
    }

    protected function makeReplacements($line, array $replace)
    {
        if (! str_contains($line, '{$')) {
            return parent::makeReplacements($line, $replace);
        }

        $placeholders = [];

        foreach ($replace as $name => $value) {
            $placeholders['{$'.$name.'}'] = (string) $value;
        }

        return strtr($line, $placeholders);
    }
}
