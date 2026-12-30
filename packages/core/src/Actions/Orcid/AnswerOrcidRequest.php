<?php

namespace Pkp\Core\Actions\Orcid;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Publications\MarkPublicationChanged;
use Pkp\Core\Events\OrcidDepositRequested;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\User;
use Pkp\Core\Orcid\OrcidGrant;

/** What comes of the link in an email: somebody confirmed their iD at ORCID, or did not want to. */
final readonly class AnswerOrcidRequest
{
    public function __construct(private MarkPublicationChanged $mark) {}

    /**
     * What is published is added to the record by KeepOrcidRecords.
     *
     * @param  Collection<int, Contributor>  $contributors  the same person in the versions of a submission
     */
    public function connect(Collection $contributors, OrcidGrant $grant): void
    {
        DB::transaction(function () use ($contributors, $grant) {
            foreach ($contributors as $contributor) {
                $contributor->orcid_verification_requested = null;
                $contributor->connectOrcid($grant);
                $this->mark->handle($contributor->publication, null, isMetadata: false);
            }
        });
    }

    /** @param Collection<int, Contributor> $contributors */
    public function deny(Collection $contributors): void
    {
        DB::transaction(function () use ($contributors) {
            foreach ($contributors as $contributor) {
                $contributor->orcid_verification_requested = null;
                $contributor->denyOrcid();
            }
        });
    }

    /** A reviewer allows the context to add reviews to the record. Those that are waiting for it follow. */
    public function connectReviewer(User $reviewer, Context $context, OrcidGrant $grant): void
    {
        DB::transaction(function () use ($reviewer, $context, $grant) {
            $reviewer->connectOrcid($grant);
            $reviewer->reviewAssignments()->active()->confirmedByEditor()->whereNotNull('date_completed')
                ->whereHas('submission', fn ($submissions) => $submissions->where('context_id', $context->id))
                ->get()
                ->each(fn (ReviewAssignment $review) => OrcidDepositRequested::dispatch($review));
        });
    }
}
