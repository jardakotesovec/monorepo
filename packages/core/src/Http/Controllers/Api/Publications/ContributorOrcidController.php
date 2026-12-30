<?php

namespace Pkp\Core\Http\Controllers\Api\Publications;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Pkp\Core\Actions\Orcid\AskForOrcid;
use Pkp\Core\Actions\Orcid\RemoveOrcid;
use Pkp\Core\Events\OrcidDepositRequested;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Http\Resources\Publications\ContributorResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Orcid\OrcidSettings;

/** The ORCID iD of a contributor. Nobody can enter one: the person confirms it at ORCID. */
final class ContributorOrcidController
{
    /** Asks the contributor by email. Doing it again sends a new link. */
    public function ask(Request $request, Context $context, Submission $submission, Publication $publication, Contributor $contributor, AskForOrcid $ask): ContributorResource
    {
        $contributor->setRelation('publication', $publication);
        $ask->handle($contributor, $request->user());

        return new ContributorResource($contributor->load(ContributorResource::RELATIONS)->loadExists('authorResponses'));
    }

    /** Adds the published article to the record, also if the person has deleted it there. What came of it is in the history of the submission. */
    public function deposit(Context $context, Submission $submission, Publication $publication, Contributor $contributor): Response
    {
        if (OrcidSettings::forDeposits($context) === null || ! $contributor->hasOrcidAccess()
            || ! $publication->isPublished() || $submission->current_publication_id !== $publication->id) {
            throw new StateConflict('orcid_not_possible', __('orcid.deposit.notPossible'));
        }

        OrcidDepositRequested::dispatch($contributor, isWanted: true);

        return response()->noContent(202);
    }

    public function destroy(Request $request, Context $context, Submission $submission, Publication $publication, Contributor $contributor, RemoveOrcid $remove): Response
    {
        $remove->handle($contributor->setRelation('publication', $publication), $context, $request->user());

        return response()->noContent();
    }
}
