<?php

namespace Pkp\Galleys;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Publications\MarkPublicationChanged;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;

/** Adds or changes a galley. Its file is added like any other, see AddSubmissionFile, and stays when the galley becomes a link. */
final readonly class SaveGalley
{
    public function __construct(private MarkPublicationChanged $mark) {}

    /** @param array<string, mixed> $changes by attribute name */
    public function handle(Publication $publication, Galley $galley, array $changes, ?User $actor): Galley
    {
        return DB::transaction(function () use ($publication, $galley, $changes, $actor) {
            $galley->patch($changes);
            $galley->seq ??= 1 + (int) $publication->galleys()->reorder()->max('seq');
            $galley->publication()->associate($publication)->save();
            $this->mark->handle($publication, $actor, isMetadata: false);

            return $galley->unsetRelation('submissionFile');
        });
    }
}
