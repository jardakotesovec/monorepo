<?php

namespace Pkp\Core\Actions\Files;

use Illuminate\Container\Attributes\Storage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Models\LibraryFile;

final readonly class DeleteLibraryFile
{
    public function __construct(#[Storage('local')] private Filesystem $disk) {}

    public function handle(LibraryFile $file): void
    {
        $file->delete();
        DB::afterCommit(fn () => $this->disk->delete($file->path()));
    }
}
