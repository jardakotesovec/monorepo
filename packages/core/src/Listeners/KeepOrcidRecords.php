<?php

namespace Pkp\Core\Listeners;

use Carbon\CarbonInterface;
use Pkp\Core\Actions\Orcid\AskForOrcid;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Events\DecisionRecorded;
use Pkp\Core\Events\OrcidDepositRequested;
use Pkp\Core\Events\PublicationChanged;
use Pkp\Core\Events\PublicationPublished;
use Pkp\Core\Events\ReviewAssignmentChanged;
use Pkp\Core\Jobs\DepositOrcidReview;
use Pkp\Core\Jobs\DepositOrcidWork;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Publication;
use Pkp\Core\Orcid\OrcidSettings;

/** Asks authors for their iD when their submission is accepted, and adds what is published and reviewed to ORCID records. */
final readonly class KeepOrcidRecords
{
    public function __construct(private AskForOrcid $ask) {}

    public function handleDecisionRecorded(DecisionRecorded $event): void
    {
        $submission = $event->decision->submission;

        if (! in_array($event->decision->decision, [DecisionType::Accept, DecisionType::SkipReview], true)
            || ! $submission->context->orcid_send_mail_to_authors_on_publication
            || OrcidSettings::active($submission->context) === null) {
            return;
        }

        foreach ($submission->currentPublication->contributors()->get() as $contributor) {
            $contributor->setRelation('publication', $submission->currentPublication);

            // Who said no is not asked again by the system.
            if (blank($contributor->orcid_access_denied) && $this->ask->obstacle($contributor) === null) {
                $this->ask->handle($contributor, null);
            }
        }
    }

    public function handlePublicationPublished(PublicationPublished $event): void
    {
        if (! $this->canDeposit($event->publication)) {
            return;
        }

        $this->depositWorks($event->publication);
        $event->publication->submission->reviewAssignments()->active()->whereNotNull('date_completed')->pluck('review_id')
            ->each(fn (int $id) => DepositOrcidReview::dispatch($id)->afterCommit());
    }

    public function handlePublicationChanged(PublicationChanged $event): void
    {
        if ($event->publication->isPublished() && $this->canDeposit($event->publication)) {
            $this->depositWorks($event->publication, now()->addMinutes(5));
        }
    }

    public function handleReviewAssignmentChanged(ReviewAssignmentChanged $event): void
    {
        if ($event->review->isConfirmedByEditor() && OrcidSettings::forDeposits($event->review->submission->context) !== null) {
            DepositOrcidReview::dispatch($event->review->id)->afterCommit();
        }
    }

    /** An editor asked for it, or somebody has just allowed it. */
    public function handleOrcidDepositRequested(OrcidDepositRequested $event): void
    {
        $event->work instanceof Contributor
            ? DepositOrcidWork::dispatch($event->work->id, isWanted: $event->isWanted)->afterCommit()
            : DepositOrcidReview::dispatch($event->work->id, isWanted: $event->isWanted)->afterCommit();
    }

    private function canDeposit(Publication $publication): bool
    {
        return OrcidSettings::forDeposits($publication->submission->context) !== null;
    }

    private function depositWorks(Publication $publication, ?CarbonInterface $at = null): void
    {
        $publication->contributors()->get()
            ->filter(fn (Contributor $contributor) => filled($contributor->orcid) && filled($contributor->orcid_access_token))
            ->each(fn (Contributor $contributor) => DepositOrcidWork::dispatch($contributor->id)->delay($at)->afterCommit());
    }
}
