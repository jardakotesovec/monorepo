<?php

namespace App\Actions\Publications;

use App\Actions\Concerns\LocksSubmission;
use App\Actions\Files\DeleteSubmissionFile;
use App\Actions\Submissions\UpdateCurrentPublication;
use App\Events\PublicationDeleted;
use App\Exceptions\StateConflict;
use App\Models\Galley;
use App\Models\Publication;
use App\Models\SubmissionFile;
use App\Models\User;
use App\Publications\CoverImages;
use Illuminate\Support\Facades\DB;

/** Deletes a version that is not online, with its contributors, references, galleys and files. */
final readonly class DeletePublication
{
    use LocksSubmission;

    public function __construct(
        private DeleteGalley $deleteGalley,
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

            $publication->galleys()->get()->each(fn (Galley $galley) => $this->deleteGalley->handle($galley, $actor));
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
