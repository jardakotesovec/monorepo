<?php

namespace Pkp\Core\Actions\Publications;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Concerns\LocksSubmission;
use Pkp\Core\Actions\Files\DeleteSubmissionFile;
use Pkp\Core\Actions\Submissions\UpdateCurrentPublication;
use Pkp\Core\Events\PublicationDeleted;
use Pkp\Core\Events\PublicationDeleting;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;
use Pkp\Core\Publications\CoverImages;

/** Deletes a version that is not online, with its contributors, references and files, and what the application has beside them. */
final readonly class DeletePublication
{
    use LocksSubmission;

    public function __construct(
        private DeleteSubmissionFile $deleteFile,
        private CoverImages $covers,
        private UpdateCurrentPublication $updateCurrent,
    ) {}

    public function handle(Publication $publication, ?User $actor): void
    {
        DB::transaction(function () use ($publication, $actor) {
            $submission = $this->lockVersions($publication);

            if ($publication->status->isLocked()) {
                throw new StateConflict('unpublish_first', __('api.publication.403.cantDeletePublished'));
            }

            if ($submission->publications()->count() === 1) {
                throw new StateConflict('last_version', __('publication.version.cannotDeleteLast'));
            }

            PublicationDeleting::dispatch($publication, $actor);

            $publication->files()->get()->each(fn (SubmissionFile $file) => $this->deleteFile->handle($file, $actor));
            $this->covers->delete($publication);

            // No foreign key deletes these.
            $publication->vocabularies()->delete();
            $publication->notifications()->delete();
            $submission->reviewRounds()->where('publication_id', $publication->id)->update(['publication_id' => null]);

            $publication->delete();
            $this->updateCurrent->handle($submission);

            PublicationDeleted::dispatch($publication, $actor);
        });
    }
}
