<?php

namespace Pkp\Core\Actions\Files;

use Pkp\Core\Enums\FileStage;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;

/**
 * Takes a file to another stage of the workflow. The copy has metadata and
 * revisions of its own and shares the file on the disk.
 */
final readonly class CopySubmissionFile
{
    public function __construct(private CreateSubmissionFile $create) {}

    /** @param Model|null $owner what the copy is attached to, see FileStage::ownerClass() */
    public function handle(SubmissionFile $file, FileStage $stage, ?User $actor, ?Model $owner = null): SubmissionFile
    {
        $metadata = array_map(fn (string $name) => $file->getAttribute($name), array_combine(
            $names = array_keys(SubmissionFile::fieldDefinitions()),
            $names,
        ));

        return $this->create->handle($file->submission, $file->file, $stage, $actor, [
            ...$metadata,
            'genre_id' => $file->genre_id,
            'uploader_user_id' => $file->uploader_user_id,
            'source_submission_file_id' => $file->id,
        ], $owner);
    }
}
