<?php

namespace App\Onix;

use Illuminate\Support\Str;
use Pkp\Core\Xml\XmlBuilder;

/**
 * Writes elements that are given as an array, in its order:
 *
 *     ['Contributor' => [
 *         'SequenceNumber' => 1,
 *         'ContributorRole' => ['A01', 'B01'],    // a list: the element is repeated
 *         'KeyNames' => null,                     // nothing in it: it is left out
 *         'NoCollection' => true,                 // an element that only has to be there
 *         ['TaxType' => '01', 'TaxRate' => 'Z'],  // without a name: these come next, with nothing around them
 *         '@language' => 'eng',                   // an attribute of "Contributor". '#' is the text beside attributes
 *     ]]
 *
 * All texts are on one line, as ONIX wants it for most of them.
 */
final class Elements
{
    /**
     * @param  array<int|string, mixed>  $elements  by name
     * @param  string  $prefix  of all names, e.g. "onix:" in a file of another format
     */
    public static function write(XmlBuilder $xml, array $elements, string $prefix = ''): void
    {
        foreach (self::filled($elements) as $name => $value) {
            is_int($name) ? self::write($xml, $value, $prefix) : self::element($xml, $name, $value, $prefix);
        }
    }

    private static function element(XmlBuilder $xml, string $name, mixed $value, string $prefix): void
    {
        if (is_array($value) && array_is_list($value)) {
            foreach ($value as $one) {
                self::element($xml, $name, $one, $prefix);
            }

            return;
        }

        $attributes = is_array($value) ? array_filter($value, fn (int|string $key) => str_starts_with((string) $key, '@'), ARRAY_FILTER_USE_KEY) : [];
        $xml->open($prefix.$name, array_combine(array_map(fn (string $key) => substr($key, 1), array_keys($attributes)), $attributes));

        match (true) {
            $value === true => null,
            ! is_array($value) => $xml->text(Str::squish((string) $value)),
            isset($value['#']) => $xml->text(Str::squish((string) $value['#'])),
            default => self::write($xml, array_diff_key($value, $attributes), $prefix),
        };

        $xml->close();
    }

    /**
     * Without those that have nothing in them, not even further down.
     *
     * @param  array<int|string, mixed>  $elements
     * @return array<int|string, mixed>
     */
    private static function filled(array $elements): array
    {
        $isList = array_is_list($elements);
        $filled = array_filter(
            array_map(fn (mixed $value) => is_array($value) ? self::filled($value) : $value, $elements),
            fn (mixed $value) => $value !== [] && filled($value) && $value !== false,
        );

        return $isList ? array_values($filled) : $filled;
    }
}
