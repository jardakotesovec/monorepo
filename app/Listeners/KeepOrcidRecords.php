<?php

namespace App\Listeners;

use App\Actions\Orcid\AskForOrcid;
use App\Enums\DecisionType;
use App\Events\DecisionRecorded;
use App\Events\PublicationChanged;
use App\Events\PublicationPublished;
use App\Events\ReviewAssignmentChanged;
use App\Jobs\DepositOrcidReview;
use App\Jobs\DepositOrcidWork;
use App\Models\Contributor;
use App\Models\Publication;
use App\Orcid\OrcidSettings;
use Carbon\CarbonInterface;

/** Asks authors for their iD when their article is accepted, and adds what is published and reviewed to ORCID records. */
final readonly class KeepOrcidRecords
{
    public function __construct(private AskForOrcid $ask) {}

    public function handleDecision(DecisionRecorded $event): void
    {
        $submission = $event->decision->submission;

        if (! in_array($event->decision->decision, [DecisionType::Accept, DecisionType::SkipReview], true)
            || ! $submission->journal->orcid_send_mail_to_authors_on_publication
            || OrcidSettings::active($submission->journal) === null) {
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

    public function handlePublished(PublicationPublished $event): void
    {
        if (! $this->canDeposit($event->publication)) {
            return;
        }

        $this->depositWorks($event->publication);
        $event->publication->submission->reviewAssignments()->active()->whereNotNull('date_completed')->pluck('review_id')
            ->each(fn (int $id) => DepositOrcidReview::dispatch($id)->afterCommit());
    }

    public function handleChanged(PublicationChanged $event): void
    {
        if ($event->publication->isPublished() && $this->canDeposit($event->publication)) {
            $this->depositWorks($event->publication, now()->addMinutes(5));
        }
    }

    public function handleReviewChanged(ReviewAssignmentChanged $event): void
    {
        if ($event->review->isConfirmedByEditor() && OrcidSettings::active($event->review->submission->journal)?->isMember()) {
            DepositOrcidReview::dispatch($event->review->id)->afterCommit();
        }
    }

    private function canDeposit(Publication $publication): bool
    {
        return OrcidSettings::active($publication->submission->journal)?->isMember() === true;
    }

    private function depositWorks(Publication $publication, ?CarbonInterface $at = null): void
    {
        $publication->contributors()->get()
            ->filter(fn (Contributor $contributor) => filled($contributor->orcid) && filled($contributor->orcid_access_token))
            ->each(fn (Contributor $contributor) => DepositOrcidWork::dispatch($contributor->id)->delay($at)->afterCommit());
    }
}
