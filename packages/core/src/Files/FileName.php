<?php

namespace Pkp\Core\Files;

use Illuminate\Support\Str;

final class FileName
{
    /** A name from outside, safe to keep and to offer for download. */
    public static function clean(string $name): string
    {
        $name = trim(preg_replace('/[\x00-\x1F\x7F\/\\\\]+/u', '', Str::afterLast(str_replace('\\', '/', $name), '/')) ?? '', " .\t");

        if ($name === '') {
            return 'file';
        }

        $extension = pathinfo($name, PATHINFO_EXTENSION);
        $suffix = $extension === '' ? '' : ".$extension";

        // The column holds 127 characters.
        return Str::limit(Str::substr($name, 0, Str::length($name) - Str::length($suffix)), 127 - Str::length($suffix), '').$suffix;
    }

    /** The name for a download has the extension of the file on the disk. */
    public static function forDownload(string $name, string $path): string
    {
        $name = self::clean($name);
        $extension = str_ends_with($path, '.tar.gz') ? 'tar.gz' : pathinfo($path, PATHINFO_EXTENSION);

        return $extension === '' || str_ends_with(Str::lower($name), '.'.Str::lower($extension)) ? $name : "$name.$extension";
    }

    /** The extension for the file on the disk. What could be run by a web server becomes txt. */
    public static function safeExtension(string $name): string
    {
        $lower = Str::lower($name);

        if (str_ends_with($lower, '.tar.gz')) {
            return 'tar.gz';
        }

        $extension = pathinfo($lower, PATHINFO_EXTENSION);

        return $extension === '' || strlen($extension) > 6 || ! ctype_alnum($extension) || preg_match('/^(php\d?|phtml|phar|pht|cgi|pl|py|sh|asp|aspx|jsp)$/', $extension)
            ? 'txt'
            : $extension;
    }
}
