<?php

namespace App\Actions\Publications;

use App\Enums\FileStage;
use App\Files\StoredFiles;
use App\Models\Galley;
use App\Models\Publication;
use App\Models\SubmissionFile;
use App\Models\VariantGroup;
use Illuminate\Container\Attributes\Storage;
use Illuminate\Contracts\Filesystem\Filesystem;

/**
 * Gives a new version galleys, media, JATS and full text of its own. They share
 * the files on the disk with those of the old version until one is replaced.
 */
final readonly class CopyVersionFiles
{
    public function __construct(private StoredFiles $stored, #[Storage('local')] private Filesystem $disk) {}

    public function handle(Publication $source, Publication $version, bool $keepDois): void
    {
        foreach ($source->galleys()->with('submissionFile')->get() as $galley) {
            $copy = $galley->replicate($keepDois ? null : ['doi_id'])->setRelations([])
                ->fill(['publication_id' => $version->id, 'submission_file_id' => null]);
            $copy->save();

            if ($galley->submissionFile) {
                $copy->update(['submission_file_id' => $this->copy($galley->submissionFile, $copy)->id]);
            }
        }

        $groups = [];

        foreach ($source->files()->orderBy('submission_file_id')->get() as $file) {
            $copy = $this->copy($file, $version);

            if ($file->variant_group_id !== null) {
                $groups[$file->variant_group_id] ??= VariantGroup::create()->id;
                $copy->update(['variant_group_id' => $groups[$file->variant_group_id]]);
            }
        }
    }

    private function copy(SubmissionFile $file, Publication|Galley|SubmissionFile $owner): SubmissionFile
    {
        $copy = $file->replicate()->setRelations([]);
        $copy->owner()->associate($owner)->save();

        $copies = [];

        foreach ($file->dependentFiles()->get() as $dependent) {
            $copies[$dependent->submission_file_id] = $this->copy($dependent, $copy)->submission_file_id;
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
