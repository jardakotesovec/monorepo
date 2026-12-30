<?php

namespace Pkp\Core\Localization;

use Symfony\Component\Intl\Currencies;
use Symfony\Component\Intl\Locales;

/** The currencies that somebody can ask for, in the language of the reader. */
final class CurrencyNames
{
    /**
     * @param  string|null  $also  the code of one that is chosen already, although no country has it any more
     * @return list<array{code: string, name: string}>
     */
    public static function all(?string $also = null): array
    {
        $locale = str_replace('@', '_', app()->getLocale());

        return collect(Currencies::getNames(Locales::exists($locale) ? $locale : 'en'))
            ->filter(fn (string $name, string $code) => $code === $also || Currencies::isValidInAnyCountry($code))
            ->map(fn (string $name, string $code) => ['code' => $code, 'name' => $name])
            ->values()
            ->all();
    }
}
