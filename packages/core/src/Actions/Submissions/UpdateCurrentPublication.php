<?php

namespace Pkp\Core\Actions\Submissions;

use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;

/** The current version is the last one that is online, or if none is, the last one. Call it when a version comes or goes. */
final readonly class UpdateCurrentPublication
{
    public function handle(Submission $submission): void
    {
        $publications = $submission->publications()->without('settingRows')->versionOrder()->get();
        $current = $publications->last(fn (Publication $publication) => $publication->isPublished()) ?? $publications->last();

        $submission->update(['current_publication_id' => $current?->id]);
        $submission->unsetRelation('currentPublication');
    }
}
