<?php

namespace App\Onix;

use Illuminate\Support\Facades\File;

/** What the codes of ONIX mean. The names are those of EDItEUR, in the languages that it has, otherwise in English. */
final class CodeLists
{
    /** @var array<string, array{issue: string, names: array<int, array<string, string>>, discontinued: array<int, list<string>>}> by language */
    private array $files = [];

    /** Whether the list has the code, also one that is not to be used any more: books can have it from before. */
    public function has(CodeList $list, string $code): bool
    {
        return isset($this->names($list)[$code]);
    }

    public function name(CodeList $list, ?string $code, ?string $locale = null): ?string
    {
        return $code === null ? null : $this->names($list, $locale)[$code] ?? null;
    }

    /** @return list<array{code: string, name: string, isDiscontinued: bool}> in the language of the interface */
    public function choices(CodeList $list): array
    {
        $discontinued = $this->file(app()->getLocale())['discontinued'][$list->value] ?? [];

        // For PHP the code "10" is a number when it is a key.
        return collect($this->names($list))
            ->map(fn (string $name, int|string $code) => ['code' => (string) $code, 'name' => $name, 'isDiscontinued' => in_array((string) $code, $discontinued, true)])
            ->values()->all();
    }

    /** @return array<string, string> */
    private function names(CodeList $list, ?string $locale = null): array
    {
        return $this->file($locale ?? app()->getLocale())['names'][$list->value];
    }

    /** @return array{issue: string, names: array<int, array<string, string>>, discontinued: array<int, list<string>>} */
    private function file(string $locale): array
    {
        $path = resource_path("onix/$locale.json");

        return $this->files[$locale] ??= File::json(is_file($path) ? $path : resource_path('onix/en.json'));
    }
}
