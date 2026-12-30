<?php

namespace Pkp\Core\Files;

use Illuminate\Container\Attributes\Storage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Models\LibraryFile;
use Pkp\Core\Models\StoredFile;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\SubmissionFileRevision;
use Pkp\Core\Models\TemporaryFile;

/** The files of submissions on the private disk. Several submission files can share one. */
final readonly class StoredFiles
{
    public function __construct(#[Storage('local')] private Filesystem $disk, private Uploads $uploads, private ApplicationDefinition $application) {}

    /** Take an upload over into the folder of the submission. */
    public function add(TemporaryFile $upload, Submission $submission): StoredFile
    {
        $path = $this->newPath($submission, FileName::safeExtension($upload->original_file_name));
        $this->uploads->moveTo($upload, $this->disk, $path);

        return StoredFile::create(['path' => $path, 'mimetype' => $upload->file_type]);
    }

    /** A file from a library, which stays there. */
    public function copyOf(LibraryFile $file, Submission $submission): StoredFile
    {
        $path = $this->newPath($submission, FileName::safeExtension($file->original_file_name));
        $this->disk->copy($file->path(), $path);

        return StoredFile::create(['path' => $path, 'mimetype' => $file->file_type]);
    }

    /** Something that the application made itself. */
    public function write(string $content, string $extension, string $type, Submission $submission): StoredFile
    {
        $path = $this->newPath($submission, $extension);
        $this->disk->put($path, $content);

        return StoredFile::create(['path' => $path, 'mimetype' => $type]);
    }

    /** Null if the file is missing on the disk. */
    public function size(StoredFile $file): ?int
    {
        return $this->disk->exists($file->path) ? $this->disk->size($file->path) : null;
    }

    /**
     * Delete those that no submission file has now or had in an earlier revision.
     *
     * @param  iterable<int>  $ids
     */
    public function deleteUnused(iterable $ids): void
    {
        $unused = StoredFile::query()
            ->whereKey(collect($ids)->all())
            ->whereNotExists(SubmissionFile::query()->toBase()->whereColumn('submission_files.file_id', 'files.file_id'))
            ->whereNotExists(SubmissionFileRevision::query()->toBase()->whereColumn('submission_file_revisions.file_id', 'files.file_id'))
            ->get();

        StoredFile::query()->whereKey($unused->modelKeys())->delete();

        // Not before it is certain that the rows are gone.
        DB::afterCommit(fn () => $this->disk->delete($unused->pluck('path')->all()));
    }

    /** In the folder of the submission. What is written there is deleted if the transaction fails. */
    private function newPath(Submission $submission, string $extension): string
    {
        $context = $this->application->context();
        $path = "$context->directory/$submission->context_id/$context->works/$submission->id/".strtolower(Str::ulid()).".$extension";
        DB::afterRollBack(fn () => $this->disk->delete($path));

        return $path;
    }
}
