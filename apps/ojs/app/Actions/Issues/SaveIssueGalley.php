<?php

namespace App\Actions\Issues;

use App\Models\IssueFile;
use App\Models\IssueGalley;
use Illuminate\Container\Attributes\Storage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Pkp\Core\Files\FileName;
use Pkp\Core\Files\Uploads;
use Pkp\Core\Models\TemporaryFile;

/** Saves a new or changed issue galley. An upload takes the place of the present file. */
final readonly class SaveIssueGalley
{
    public function __construct(#[Storage('local')] private Filesystem $disk, private Uploads $uploads, private DeleteIssueFile $deleteFile) {}

    /** @param array<string, mixed> $changes by attribute name */
    public function handle(IssueGalley $galley, array $changes, ?TemporaryFile $upload = null): IssueGalley
    {
        return DB::transaction(function () use ($galley, $changes, $upload) {
            $galley->patch($changes);
            $previous = $upload !== null && $galley->exists ? $galley->file : null;

            if ($upload !== null) {
                $galley->file()->associate($this->store($galley, $upload));
            }

            $galley->save();

            if ($previous !== null) {
                $this->deleteFile->handle($previous->setRelation('issue', $galley->issue));
            }

            return $galley;
        });
    }

    private function store(IssueGalley $galley, TemporaryFile $upload): IssueFile
    {
        $file = $galley->issue->files()->create([
            'file_name' => strtolower(Str::ulid()).'.'.FileName::safeExtension($upload->original_file_name),
            'original_file_name' => $upload->original_file_name,
            'file_type' => $upload->file_type,
            'file_size' => $upload->file_size,
        ])->setRelation('issue', $galley->issue);

        $path = $file->path();
        DB::afterRollBack(fn () => $this->disk->delete($path));
        $this->uploads->moveTo($upload, $this->disk, $path);

        return $file;
    }
}
