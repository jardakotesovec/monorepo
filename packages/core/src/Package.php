<?php

namespace Pkp\Core;

/** What the applications for contexts, presses and preprint servers have in common. See docs/using-the-core.md. */
final class Package
{
    /** A file of this package, e.g. to include its routes. */
    public static function path(string $path): string
    {
        return dirname(__DIR__)."/$path";
    }
}
