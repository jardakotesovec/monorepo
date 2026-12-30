<?php

namespace Pkp\Core\Actions\Orcid;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Publications\MarkPublicationChanged;
use Pkp\Core\Jobs\RevokeOrcidAccess;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\User;

/**
 * Takes the ORCID iD from an account or a contributor, and gives back the access
 * to the record. What is on the record stays there. The person can delete it at ORCID.
 */
final readonly class RemoveOrcid
{
    public function __construct(private MarkPublicationChanged $mark) {}

    /** @param Context|null $context where the person is now, null for the site */
    public function handle(User|Contributor $person, ?Context $context, User $actor): void
    {
        DB::transaction(function () use ($person, $context, $actor) {
            if (filled($person->orcid) && filled($person->orcid_access_token)) {
                RevokeOrcidAccess::dispatch($context?->id, $person->orcid, $person->orcid_access_token)->afterCommit();
            }

            $person->clearOrcid()->save();

            if ($person instanceof Contributor) {
                $this->mark->handle($person->publication, $actor);
            }
        });
    }
}
