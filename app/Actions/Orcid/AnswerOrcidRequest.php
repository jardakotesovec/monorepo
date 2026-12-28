<?php

namespace App\Actions\Orcid;

use App\Actions\Publications\MarkPublicationChanged;
use App\Jobs\DepositOrcidReview;
use App\Models\Contributor;
use App\Models\Journal;
use App\Models\User;
use App\Orcid\OrcidGrant;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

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

    /** A reviewer allows the journal to add reviews to the record. Those that are waiting for it follow. */
    public function connectReviewer(User $reviewer, Journal $journal, OrcidGrant $grant): void
    {
        DB::transaction(function () use ($reviewer, $journal, $grant) {
            $reviewer->connectOrcid($grant);
            $reviewer->reviewAssignments()->active()->confirmedByEditor()->whereNotNull('date_completed')
                ->whereHas('submission', fn ($submissions) => $submissions->where('context_id', $journal->id))
                ->pluck('review_id')
                ->each(fn (int $id) => DepositOrcidReview::dispatch($id)->afterCommit());
        });
    }
}
