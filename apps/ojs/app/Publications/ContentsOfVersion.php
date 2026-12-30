<?php

namespace App\Publications;

use App\Enums\IssueAssignment;
use Pkp\Core\Actions\Files\CopyFileToVersion;
use Pkp\Core\Publications\VersionCopy;

/** What an article has in each of its versions beside what every work has: its galleys, and its place in an issue. */
final readonly class ContentsOfVersion
{
    public function __construct(private CopyFileToVersion $copyFile) {}

    /** To a new version, see CreateVersion. */
    public function copy(VersionCopy $copy): void
    {
        // Somebody has to choose the issue again, except for what goes online ahead of it: that must not begin to wait.
        if ($copy->source->issue_assignment !== IssueAssignment::BeforeIssue) {
            $copy->version->update(['issue_assignment' => null]);
        }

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
