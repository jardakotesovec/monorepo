<?php

namespace Pkp\Core\Search;

use Illuminate\Support\Facades\Process;
use Pkp\Core\Extensions\Contracts\TextExtractor;

/**
 * Lets a program of the server read the file, e.g. pdftotext. Which one is in
 * config('pkp.search.extractors'), as a list of the program and its arguments,
 * so that no shell is involved.
 */
final class CommandExtractor implements TextExtractor
{
    private const int SECONDS = 120;

    public function supports(string $mimeType): bool
    {
        return isset(config('pkp.search.extractors')[$mimeType]);
    }

    public function extract(string $path, string $mimeType): string
    {
        $command = array_map(fn (string $argument) => $argument === '%s' ? $path : $argument, config('pkp.search.extractors')[$mimeType]);

        return Process::timeout(self::SECONDS)->run($command)->throw()->output();
    }
}
