<?php

namespace Pkp\Core\Actions\Files;

use Illuminate\Container\Attributes\Storage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Pkp\Core\Files\FileName;
use Pkp\Core\Files\Uploads;
use Pkp\Core\Models\LibraryFile;
use Pkp\Core\Models\TemporaryFile;

/** Saves a new or changed file of a library. An upload takes the place of the present file. */
final readonly class SaveLibraryFile
{
    public function __construct(#[Storage('local')] private Filesystem $disk, private Uploads $uploads) {}

    /** @param array<string, mixed> $changes by attribute name; localized values are merged */
    public function handle(LibraryFile $file, array $changes, ?TemporaryFile $upload = null): LibraryFile
    {
        return DB::transaction(function () use ($file, $changes, $upload) {
            $file->patch($changes);

            if ($upload !== null) {
                $this->replace($file, $upload);
            }

            $file->save();

            return $file;
        });
    }

    private function replace(LibraryFile $file, TemporaryFile $upload): void
    {
        $previous = $file->exists ? $file->path() : null;

        $file->fill([
            'file_name' => strtolower(Str::ulid()).'.'.FileName::safeExtension($upload->original_file_name),
            'original_file_name' => $upload->original_file_name,
            'file_type' => $upload->file_type,
            'file_size' => $upload->file_size,
        ]);

        $path = $file->path();
        DB::afterRollBack(fn () => $this->disk->delete($path));
        $this->uploads->moveTo($upload, $this->disk, $path);

        if ($previous !== null) {
            DB::afterCommit(fn () => $this->disk->delete($previous));
        }
    }
}
