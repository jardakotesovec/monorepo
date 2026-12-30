<?php

namespace App\Onix;

use Illuminate\Support\Facades\File;

/** The subjects for books of EDItEUR, https://ns.editeur.org/thema. FJH is a part of FJ, which is a part of F. */
final class Thema
{
    /** Terms that are from this scheme have it as their source. */
    public const string SOURCE = 'thema';

    private const int LIMIT = 30;

    /** @var array<string, array{version: string, names: array<string, string>}> by language */
    private array $files = [];

    public function has(string $code): bool
    {
        return isset($this->file('en')['names'][$code]);
    }

    public function name(string $code, string $locale): ?string
    {
        return $this->file($locale)['names'][$code] ?? null;
    }

    /** Of the scheme, e.g. "1.6" */
    public function version(string $locale): string
    {
        return $this->file($locale)['version'];
    }

    /**
     * The subject whose code or name was typed goes first, then those whose code begins so, then what has the text anywhere.
     *
     * @return array<string, string> names by code
     */
    public function search(string $text, string $locale): array
    {
        $text = mb_strtolower(trim($text));
        $rank = fn (string $name, string $code) => match (true) {
            in_array($text, [mb_strtolower($code), mb_strtolower($name)], true) => 1,
            str_starts_with(mb_strtolower($code), $text) => 2,
            str_contains(mb_strtolower("$code $name"), $text) => 3,
            default => null,
        };

        return collect($this->file($locale)['names'])
            ->groupBy($rank, preserveKeys: true)->forget('')->sortKeys()
            ->collapseWithKeys()->take(self::LIMIT)->all();
    }

    /**
     * Pairs of a subject and one that is a part of it. EDItEUR advises against giving both to a book.
     *
     * @param  list<string>  $codes
     * @return list<array{string, string}>
     */
    public function overlaps(array $codes): array
    {
        return array_values(array_filter(
            collect($codes)->unique()->crossJoin($codes)->all(),
            fn (array $pair) => $pair[0] !== $pair[1] && str_starts_with($pair[1], $pair[0]),
        ));
    }

    /** @return array{version: string, names: array<string, string>} */
    private function file(string $locale): array
    {
        $path = resource_path("thema/$locale.json");

        return $this->files[$locale] ??= File::json(is_file($path) ? $path : resource_path('thema/en.json'));
    }
}
