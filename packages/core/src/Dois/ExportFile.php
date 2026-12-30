<?php

namespace Pkp\Core\Dois;

use RuntimeException;
use ZipArchive;

/** Something to download. */
final readonly class ExportFile
{
    public function __construct(public string $name, public string $type, public string $content) {}

    /**
     * XML documents, packed in one file if there are several.
     *
     * @param  string  $name  of the file, without an extension
     * @param  non-empty-array<string, string>  $documents  by their names, without an extension
     */
    public static function ofXml(string $name, array $documents): self
    {
        if (count($documents) === 1) {
            return new self("$name.xml", 'application/xml', array_first($documents));
        }

        $path = (string) tempnam(sys_get_temp_dir(), 'dois');

        try {
            $archive = new ZipArchive;

            if ($archive->open($path, ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('The archive cannot be written.');
            }

            foreach ($documents as $document => $xml) {
                $archive->addFromString("$document.xml", $xml);
            }

            $archive->close();

            return new self("$name.zip", 'application/zip', (string) file_get_contents($path));
        } finally {
            @unlink($path);
        }
    }
}
