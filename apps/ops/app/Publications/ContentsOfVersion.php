<?php

namespace App\Publications;

use Pkp\Core\Actions\Files\CopyFileToVersion;
use Pkp\Core\Publications\VersionCopy;

/** What a preprint has in each of its versions beside what every work has: its galleys. */
final readonly class ContentsOfVersion
{
    public function __construct(private CopyFileToVersion $copyFile) {}

    /** To a new version, see CreateVersion. */
    public function copy(VersionCopy $copy): void
    {
        foreach ($copy->source->galleys()->with('submissionFile')->get() as $galley) {
            $new = $galley->replicate($copy->keepsDois ? null : ['doi_id'])->setRelations([])
                ->fill(['publication_id' => $copy->version->id, 'submission_file_id' => null]);
            $new->save();

            if ($galley->submissionFile) {
                $new->update(['submission_file_id' => $this->copyFile->handle($galley->submissionFile, $new)->id]);
            }
        }
    }
}
