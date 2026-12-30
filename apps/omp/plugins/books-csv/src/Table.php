<?php

namespace BooksCsv;

use Generator;
use Pkp\Core\ImportExport\RunFailed;

/** Reads the file: the first line has the names of the columns, in any order. */
final readonly class Table
{
    public const array COLUMNS = ['pressPath', 'authorString', 'title', 'abstract', 'seriesPath', 'year', 'isEditedVolume', 'locale', 'filename', 'doi'];

    public function __construct(private string $path) {}

    /**
     * @return Generator<int, array<string, string>> by the number of the line, counted as a spreadsheet does, and the name of the column
     *
     * @throws RunFailed
     */
    public function rows(): Generator
    {
        $file = fopen($this->path, 'r');
        // Programs for spreadsheets put this in front of UTF-8.
        $first = preg_replace('/^\xEF\xBB\xBF/', '', (string) fgets($file));
        $separator = array_find([',', ';', "\t"], fn (string $sign) => $this->isHeader(str_getcsv($first, $sign, escape: '')))
            ?? throw new RunFailed(__('plugins.importexport.csv.header', ['columns' => implode(', ', self::COLUMNS)]));
        $header = $this->trimmed(str_getcsv($first, $separator, escape: ''));

        for ($line = 2; ($cells = fgetcsv($file, separator: $separator, escape: '')) !== false; $line++) {
            $cells = $this->trimmed($cells);

            // Excel does this unless it is told to save as "CSV UTF-8".
            if (! mb_check_encoding($cells, 'UTF-8')) {
                throw new RunFailed(__('plugins.importexport.csv.encoding', ['line' => $line]));
            }

            if (implode('', $cells) !== '') {
                yield $line => array_combine($header, array_slice(array_pad($cells, count($header), ''), 0, count($header)));
            }
        }

        fclose($file);
    }

    /** @param list<string|null> $cells */
    private function isHeader(array $cells): bool
    {
        return array_diff(self::COLUMNS, $this->trimmed($cells)) === [];
    }

    /**
     * @param  list<string|null>  $cells
     * @return list<string>
     */
    private function trimmed(array $cells): array
    {
        return array_map(fn (?string $cell) => trim($cell ?? ''), $cells);
    }
}
