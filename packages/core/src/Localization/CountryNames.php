<?php

namespace Pkp\Core\Localization;

use Symfony\Component\Intl\Countries;
use Symfony\Component\Intl\Locales;

/** Countries to choose from in a form. */
final class CountryNames
{
    /** @return array<string, string> name in the current language by ISO code, in alphabetical order */
    public static function all(): array
    {
        return self::in(app()->getLocale());
    }

    /** @return array<string, string> */
    public static function in(string $locale): array
    {
        $locale = str_replace('@', '_', $locale);

        return Countries::getNames(Locales::exists($locale) ? $locale : 'en');
    }
}
