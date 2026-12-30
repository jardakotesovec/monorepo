<?php

namespace Pkp\Core\Actions\Files;

use Illuminate\Container\Attributes\Storage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Files\StoredFiles;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\SubmissionFile;

/**
 * Attaches a copy of a file, with its dependent files, to a new version or to a part of it. The copy shares the file on
 * the disk with the old one until one of them is replaced.
 */
final readonly class CopyFileToVersion
{
    public function __construct(private StoredFiles $stored, #[Storage('local')] private Filesystem $disk) {}

    public function handle(SubmissionFile $file, Model $owner): SubmissionFile
    {
        $copy = $file->replicate()->setRelations([]);
        $copy->owner()->associate($owner)->save();

        $copies = [];

        foreach ($file->dependentFiles()->get() as $dependent) {
            $copies[$dependent->submission_file_id] = $this->handle($dependent, $copy)->submission_file_id;
        }

        if ($file->file_stage === FileStage::BodyText && $copies !== []) {
            $this->useOwnPictures($copy, $copies);
        }

        return $copy;
    }

    /**
     * The text of the editor has the addresses of its pictures in it.
     *
     * @param  array<int, int>  $copies  ids of the pictures of the new version by those of the old one
     */
    private function useOwnPictures(SubmissionFile $text, array $copies): void
    {
        $shared = $text->file;
        $content = preg_replace_callback(
            '~(?<=/files/|/files\\\\/)\d+(?=\\\\?/content)~',
            fn (array $id) => (string) ($copies[(int) $id[0]] ?? $id[0]),
            (string) $this->disk->get($shared->path),
        );
        $stored = $this->stored->write((string) $content, 'json', $shared->mimetype, $text->submission);
        $text->update(['file_id' => $stored->id]);
        $text->revisions()->where('file_id', $shared->id)->delete();
    }
}
