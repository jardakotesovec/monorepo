<?php

namespace App\Http\Controllers\Api\Publications;

use App\Actions\Orcid\AskForOrcid;
use App\Actions\Orcid\RemoveOrcid;
use App\Exceptions\StateConflict;
use App\Http\Resources\Publications\ContributorResource;
use App\Jobs\DepositOrcidWork;
use App\Models\Contributor;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\Submission;
use App\Orcid\OrcidSettings;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** The ORCID iD of a contributor. Nobody can enter one: the person confirms it at ORCID. */
final class ContributorOrcidController
{
    /** Asks the contributor by email. Doing it again sends a new link. */
    public function ask(Request $request, Journal $journal, Submission $submission, Publication $publication, Contributor $contributor, AskForOrcid $ask): ContributorResource
    {
        $contributor->setRelation('publication', $publication);
        $ask->handle($contributor, $request->user());

        return new ContributorResource($contributor->load(ContributorResource::RELATIONS)->loadExists('authorResponses'));
    }

    /** Adds the published article to the record, also if the person has deleted it there. What came of it is in the history of the submission. */
    public function deposit(Journal $journal, Submission $submission, Publication $publication, Contributor $contributor): Response
    {
        if (OrcidSettings::active($journal)?->isMember() !== true || ! $contributor->hasOrcidAccess()
            || ! $publication->isPublished() || $submission->current_publication_id !== $publication->id) {
            throw new StateConflict('orcid_not_possible', __('orcid.deposit.notPossible'));
        }

        DepositOrcidWork::dispatch($contributor->id, isWanted: true);

        return response()->noContent(202);
    }

    public function destroy(Request $request, Journal $journal, Submission $submission, Publication $publication, Contributor $contributor, RemoveOrcid $remove): Response
    {
        $remove->handle($contributor->setRelation('publication', $publication), $journal, $request->user());

        return response()->noContent();
    }
}
