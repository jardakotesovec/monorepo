<?php

namespace Pkp\Core\Extensions\Contracts;

/** Gets the text out of a file, so that it can be searched. */
interface TextExtractor
{
    public function supports(string $mimeType): bool;

    /**
     * @param  string  $path  of the file on this server
     * @return string UTF-8 without markup, empty if there is no text
     */
    public function extract(string $path, string $mimeType): string;
}
