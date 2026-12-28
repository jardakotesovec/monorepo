<?php

namespace App\Actions\Orcid;

use App\Actions\Publications\MarkPublicationChanged;
use App\Jobs\RevokeOrcidAccess;
use App\Models\Contributor;
use App\Models\Journal;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Takes the ORCID iD from an account or a contributor, and gives back the access
 * to the record. What is on the record stays there. The person can delete it at ORCID.
 */
final readonly class RemoveOrcid
{
    public function __construct(private MarkPublicationChanged $mark) {}

    /** @param Journal|null $journal where the person is now, null for the site */
    public function handle(User|Contributor $person, ?Journal $journal, User $actor): void
    {
        DB::transaction(function () use ($person, $journal, $actor) {
            if (filled($person->orcid) && filled($person->orcid_access_token)) {
                RevokeOrcidAccess::dispatch($journal?->id, $person->orcid, $person->orcid_access_token)->afterCommit();
            }

            $person->clearOrcid()->save();

            if ($person instanceof Contributor) {
                $this->mark->handle($person->publication, $actor);
            }
        });
    }
}
