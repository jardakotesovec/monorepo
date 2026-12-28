<?php

namespace App\Search;

use App\Extensions\Contracts\TextExtractor;
use Illuminate\Support\Facades\Process;

/**
 * Lets a program of the server read the file, e.g. pdftotext. Which one is in
 * config('ojs.search.extractors'), as a list of the program and its arguments,
 * so that no shell is involved.
 */
final class CommandExtractor implements TextExtractor
{
    private const int SECONDS = 120;

    public function supports(string $mimeType): bool
    {
        return isset(config('ojs.search.extractors')[$mimeType]);
    }

    public function extract(string $path, string $mimeType): string
    {
        $command = array_map(fn (string $argument) => $argument === '%s' ? $path : $argument, config('ojs.search.extractors')[$mimeType]);

        return Process::timeout(self::SECONDS)->run($command)->throw()->output();
    }
}
