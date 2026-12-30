<?php

namespace Pkp\Core\Support;

use Illuminate\Support\Str;

final class EnvFile
{
    /**
     * The contents of a .env file. Values arrive unchanged, whatever they contain.
     *
     * @param  array<string, string>  $variables
     */
    public static function contents(array $variables): string
    {
        return collect($variables)->map(fn (string $value, string $name) => "$name=".self::quote($value))->implode("\n")."\n";
    }

    private static function quote(string $value): string
    {
        return preg_match('~^[\w./:@+=,-]+$~', $value)
            ? $value
            : '"'.Str::of($value)->replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$']).'"';
    }
}
