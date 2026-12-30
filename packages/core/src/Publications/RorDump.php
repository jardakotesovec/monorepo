<?php

namespace Pkp\Core\Publications;

use Generator;
use RuntimeException;
use ZipArchive;

/** The whole registry as ROR hands it out: a zip archive with one JSON array of about 120,000 organisations. */
final readonly class RorDump
{
    /** The largest organisation has some ten thousand bytes. */
    private const int MAX_RECORD = 5_000_000;

    public function __construct(private string $path) {}

    /**
     * One after the other: the file is too large for the memory.
     *
     * @return Generator<int, array<string, mixed>>
     *
     * @throws RuntimeException if this is not a dump in version 2 of their schema
     */
    public function records(): Generator
    {
        $zip = new ZipArchive;

        if (($code = $zip->open($this->path, ZipArchive::RDONLY)) !== true) {
            throw new RuntimeException(__('admin.scheduledTask.UpdateRorRegistryDataset.error.zipOpen', ['code' => $code]));
        }

        try {
            yield from self::objects($this->open($zip));
        } finally {
            $zip->close();
        }
    }

    /**
     * There was a time when the archive had a file for each version of the schema.
     *
     * @return resource
     */
    private function open(ZipArchive $zip)
    {
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);

            if (! str_ends_with(strtolower($name), '.json') || str_starts_with($name, '__MACOSX')) {
                continue;
            }

            $first = self::objects($this->stream($zip, $i))->current();

            if (str_starts_with((string) data_get($first, 'admin.last_modified.schema_version'), '2')) {
                return $this->stream($zip, $i);
            }
        }

        throw new RuntimeException(__('admin.scheduledTask.UpdateRorRegistryDataset.error.jsonNotFound', ['version' => '2']));
    }

    /** @return resource */
    private function stream(ZipArchive $zip, int $index)
    {
        return $zip->getStreamIndex($index) ?: throw new RuntimeException(__('admin.scheduledTask.UpdateRorRegistryDataset.error.extract'));
    }

    /**
     * The objects of a JSON array.
     *
     * @param  resource  $stream
     * @return Generator<int, array<string, mixed>>
     */
    private static function objects($stream): Generator
    {
        $object = '';
        $depth = 0;
        $isText = false;
        $isEscaped = false;

        while (! feof($stream) && is_string($chunk = fread($stream, 65536))) {
            $position = 0;
            $length = strlen($chunk);

            while ($position < $length) {
                if ($isEscaped) {
                    // Whatever comes after a backslash is part of the text.
                    $object .= $chunk[$position++];
                    $isEscaped = false;

                    continue;
                }

                $run = strcspn($chunk, $isText ? '"\\' : '{}"', $position);
                $object .= $depth > 0 ? substr($chunk, $position, $run) : '';
                $position += $run;

                if ($position >= $length) {
                    break;
                }

                $sign = $chunk[$position++];
                $depth += $isText ? 0 : ['{' => 1, '}' => -1, '"' => 0][$sign];
                $object .= $sign;
                $isEscaped = $isText && $sign === '\\';
                $isText = $sign === '"' ? ! $isText : $isText;

                if ($depth === 0 && ! $isText) {
                    if ($sign === '}' && is_array($record = json_decode($object, true))) {
                        yield $record;
                    }

                    $object = '';
                }
            }

            if (strlen($object) > self::MAX_RECORD) {
                throw new RuntimeException(__('admin.scheduledTask.UpdateRorRegistryDataset.error.schemaVersionRead', ['file' => '', 'error' => 'A record is too long.']));
            }
        }
    }
}
