<?php

namespace Pkp\Core\Installation;

use Illuminate\Support\Facades\Lang;
use Pkp\Core\Package;
use Pkp\Core\Support\Localized;

/** Texts of the .po files that are copied into the database, where people can change them. */
final class DefaultText
{
    /**
     * Null without a translation: a text that is missing falls back to another
     * language when it is shown, a copy of the wrong language would stay.
     *
     * @param  array<string, string>  $values  by placeholder, e.g. {$contextName}
     */
    public static function get(string $key, string $locale, array $values = []): ?string
    {
        $text = Lang::get($key, [], $locale, false);

        return is_string($text) && $text !== $key ? strtr($text, $values) : null;
    }

    /**
     * @param  list<string>  $locales
     * @param  array<string, string>  $values
     */
    public static function in(array $locales, string $key, array $values = []): Localized
    {
        $texts = [];

        foreach ($locales as $locale) {
            $texts[$locale] = self::get($key, $locale, $values);
        }

        return new Localized(array_filter($texts, fn (?string $text) => $text !== null));
    }

    /** @return array<array-key, mixed> a file of database/data, that of the application if it has one */
    public static function data(string $name): array
    {
        $file = database_path("data/$name.php");

        return require is_file($file) ? $file : Package::path("database/data/$name.php");
    }
}
