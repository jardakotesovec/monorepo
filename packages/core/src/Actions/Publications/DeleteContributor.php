<?php

namespace Pkp\Core\Actions\Publications;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Concerns\LocksSubmission;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;

/** Takes somebody off the list. If it was the primary contact, the first of the others is it now. */
final readonly class DeleteContributor
{
    use LocksSubmission;

    public function __construct(private MarkPublicationChanged $mark) {}

    public function handle(Publication $publication, Contributor $contributor, ?User $actor): void
    {
        DB::transaction(function () use ($publication, $contributor, $actor) {
            $this->lockVersions($publication);

            // An answer to the reviews is always given in somebody's name.
            if ($contributor->authorResponses()->has('contributors', '=', 1)->exists()) {
                throw new StateConflict('only_author_of_response', __('submission.reviewRound.authorResponse.onlyAuthor'));
            }

            $contributor->delete();

            if (! $publication->contributors()->whereKey($publication->primary_contact_id)->exists()) {
                $publication->update(['primary_contact_id' => $publication->contributors()->first()?->id]);
            }

            $this->mark->handle($publication, $actor, isMetadata: false);
        });
    }
}
