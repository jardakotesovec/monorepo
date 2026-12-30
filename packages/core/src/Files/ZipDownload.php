<?php

namespace Pkp\Core\Files;

use Illuminate\Container\Attributes\Storage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

/** Sends several files from the private disk in one archive. */
final readonly class ZipDownload
{
    public function __construct(#[Storage('local')] private Filesystem $disk) {}

    /** @param iterable<array{path: string, name: string}> $files those that are missing on the disk are left out */
    public function send(iterable $files, string $name): BinaryFileResponse
    {
        $files = collect($files)->filter(fn (array $file) => $this->disk->exists($file['path']));
        abort_if($files->isEmpty(), 404);

        $archivePath = tempnam(sys_get_temp_dir(), 'pkp-zip-');
        $archive = new ZipArchive;
        $taken = [];

        if ($archive->open($archivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Cannot write an archive to the temporary directory.');
        }

        foreach ($files as $file) {
            $entry = $this->unique(FileName::forDownload($file['name'], $file['path']), $taken);
            $archive->addFile($this->disk->path($file['path']), $entry);
            // Documents and images are compressed already.
            $archive->setCompressionName($entry, ZipArchive::CM_STORE);
        }

        $archive->close();

        return response()->download($archivePath, $name, ['Content-Type' => 'application/zip', 'Cache-Control' => 'private, no-cache'])
            ->deleteFileAfterSend();
    }

    /** @param array<string, true> $taken */
    private function unique(string $name, array &$taken): string
    {
        $extension = pathinfo($name, PATHINFO_EXTENSION);
        $base = $extension === '' ? $name : Str::beforeLast($name, ".$extension");
        $candidate = $name;

        for ($number = 2; isset($taken[Str::lower($candidate)]); $number++) {
            $candidate = "$base ($number)".($extension === '' ? '' : ".$extension");
        }

        $taken[Str::lower($candidate)] = true;

        return $candidate;
    }
}
