<?php

namespace App\Actions\Issues;

use App\Models\IssueFile;
use Illuminate\Container\Attributes\Storage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;

/** Deletes the file of an issue galley, on the disk as soon as the transaction is through. */
final readonly class DeleteIssueFile
{
    public function __construct(#[Storage('local')] private Filesystem $disk) {}

    public function handle(IssueFile $file): void
    {
        $path = $file->path();
        $file->delete();

        DB::afterCommit(fn () => $this->disk->delete($path));
    }
}
