<?php

namespace Pkp\Core\Support;

use DateTimeInterface;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Tables for spreadsheet programs. */
final class Csv
{
    /** Whether the client asks for a table: `Accept: text/csv`. */
    public static function isWanted(Request $request): bool
    {
        return $request->prefers(['application/json', 'text/csv']) === 'text/csv';
    }

    /**
     * @param  list<string>  $header
     * @param  iterable<list<mixed>>  $rows
     * @param  array<string, string>  $headers  of the response
     */
    public static function download(string $name, array $header, iterable $rows, array $headers = []): StreamedResponse
    {
        return self::stream($name, (function () use ($header, $rows) {
            yield $header;
            yield from $rows;
        })(), $headers);
    }

    /**
     * The same if the names of the columns are among the rows.
     *
     * @param  iterable<list<mixed>>  $rows
     * @param  array<string, string>  $headers  of the response
     */
    public static function stream(string $name, iterable $rows, array $headers = []): StreamedResponse
    {
        return response()->streamDownload(function () use ($rows) {
            // Excel takes it for something else than UTF-8 otherwise.
            echo "\xEF\xBB\xBF";
            self::write($rows, ',');
        }, "$name.csv", ['Content-Type' => 'text/csv; charset=utf-8', ...$headers]);
    }

    /**
     * To attach to an email.
     *
     * @param  iterable<list<mixed>>  $rows  with the names of the columns
     */
    public static function text(iterable $rows): string
    {
        ob_start();
        self::stream('', $rows)->sendContent();

        return (string) ob_get_clean();
    }

    /** @param iterable<list<mixed>> $rows */
    public static function downloadTabSeparated(string $name, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(fn () => self::write($rows, "\t"), "$name.tsv", ['Content-Type' => 'text/tab-separated-values; charset=utf-8']);
    }

    /** @param iterable<list<mixed>> $rows */
    private static function write(iterable $rows, string $separator): void
    {
        // Thousands of rows take longer than a page, and nobody would see that the end is missing.
        set_time_limit(0);
        $out = fopen('php://output', 'w');

        foreach ($rows as $row) {
            fputcsv($out, array_map(self::cell(...), $row), $separator, escape: '');
        }

        fclose($out);
    }

    private static function cell(mixed $value): string|int|float|null
    {
        return match (true) {
            is_int($value), is_float($value), $value === null => $value,
            is_bool($value) => $value ? '1' : '0',
            $value instanceof DateTimeInterface => $value->format('Y-m-d H:i:s'),
            default => self::harmless((string) $value),
        };
    }

    /**
     * A spreadsheet would run it as a formula. Excel takes the wide signs of East
     * Asian keyboards for the same. Where a semicolon separates the cells, as in
     * many countries, or if quotes are not understood, a cell can also begin in
     * the middle. A list with hyphens stays as it is there.
     */
    private static function harmless(string $text): string
    {
        $text = (string) preg_replace('/([;\t\r\n]"*)(?=[=@]|[+\-]+[^\s+\-]|＝|＋|－|＠)/', "$1'", $text);

        return preg_match('/^(?:[=+\-@\t\r\n]|＝|＋|－|＠)/', $text) === 1 ? "'$text" : $text;
    }
}
