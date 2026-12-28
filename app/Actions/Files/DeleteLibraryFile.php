<?php

namespace App\Actions\Files;

use App\Models\LibraryFile;
use Illuminate\Container\Attributes\Storage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;

final readonly class DeleteLibraryFile
{
    public function __construct(#[Storage('local')] private Filesystem $disk) {}

    public function handle(LibraryFile $file): void
    {
        $file->delete();
        DB::afterCommit(fn () => $this->disk->delete($file->path()));
    }
}
