<?php

namespace Pkp\Core\Listeners;

use Illuminate\Support\Collection;
use Pkp\Core\Dois\DoiAssigner;
use Pkp\Core\Dois\DoiEntry;
use Pkp\Core\Dois\DoiInventory;
use Pkp\Core\Dois\DoiItems;
use Pkp\Core\Dois\DoiSettings;
use Pkp\Core\Dois\DoiUpkeep;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\DoiCreationTime;
use Pkp\Core\Enums\DoiStatus;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Events\DecisionRecorded;
use Pkp\Core\Events\PublicationChanged;
use Pkp\Core\Events\PublicationDeleted;
use Pkp\Core\Events\PublicationPublished;
use Pkp\Core\Events\PublicationScheduled;
use Pkp\Core\Events\PublicationUnpublished;
use Pkp\Core\Events\PublicationVersionCreated;
use Pkp\Core\Events\SubmissionDeleted;
use Pkp\Core\Events\SubmissionSubmitted;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

/**
 * Gives out DOIs at the time that the context has chosen, and notes when what
 * the registration agency knows is out of date.
 *
 * What cannot get a DOI is found in the list of DOIs. It never keeps anybody
 * from their work.
 */
final readonly class KeepDois
{
    public function __construct(private DoiItems $items, private DoiAssigner $assigner, private DoiUpkeep $upkeep) {}

    // Create

    public function handleSubmissionSubmitted(SubmissionSubmitted $event): void
    {
        $this->assignIfDue($event->submission, $event->actor);
    }

    public function handlePublicationVersionCreated(PublicationVersionCreated $event): void
    {
        $this->assignIfDue($event->publication->submission, $event->actor, $event->publication);
    }

    public function handleDecisionRecorded(DecisionRecorded $event): void
    {
        $submission = $event->decision->submission;

        match (true) {
            in_array($event->decision->decision, [DecisionType::Decline, DecisionType::InitialDecline], true) => $this->withdraw($submission),
            $event->decision->rules()->isRecommendation() => null,
            default => $this->assignIfDue($submission, $event->decision->editor),
        };
    }

    public function handlePublicationPublished(PublicationPublished $event): void
    {
        $publication = $event->publication;

        if ($this->settings($publication->submission)->creationTime !== DoiCreationTime::Never) {
            $this->assigner->assignTo($publication, $event->actor);
        }

        $this->upkeep->outdate($this->upkeep->versionsConcerned($publication)->flatMap($this->doisOf(...)));
    }

    /** Others may print its DOI before it is online. */
    public function handlePublicationScheduled(PublicationScheduled $event): void
    {
        if ($this->settings($event->publication->submission)->creationTime !== DoiCreationTime::Never) {
            $this->assigner->assignTo($event->publication, $event->actor);
        }
    }

    // Keep up to date

    public function handlePublicationUnpublished(PublicationUnpublished $event): void
    {
        if ($event->previousStatus === PublicationStatus::Published) {
            $this->upkeep->outdate($this->upkeep->versionsConcerned($event->publication)->flatMap($this->doisOf(...)));
        }
    }

    public function handlePublicationChanged(PublicationChanged $event): void
    {
        $publication = $event->publication;
        $settings = $this->settings($publication->submission);

        // What belongs to a version comes one by one.
        if ($settings->creationTime === DoiCreationTime::Immediately && ! $settings->isManual() && ! $publication->submission->isDraft()) {
            $this->copied($publication)->reject(fn (DoiEntry $entry) => $entry->item instanceof Publication)
                ->each(fn (DoiEntry $entry) => $this->assigner->assign($entry, $settings, $event->actor));
        }

        if ($publication->isPublished()) {
            $this->upkeep->outdate($this->doisOf($publication));
        }
    }

    // Remove

    public function handlePublicationDeleted(PublicationDeleted $event): void
    {
        $this->upkeep->deleteUnused($event->publication->submission->context);
    }

    public function handleSubmissionDeleted(SubmissionDeleted $event): void
    {
        $this->upkeep->deleteUnused($event->submission->loadMissing('context')->context);
    }

    private function settings(Submission $submission): DoiSettings
    {
        return new DoiSettings($submission->loadMissing('context')->context);
    }

    private function assignIfDue(Submission $submission, ?User $actor, ?Publication $publication = null): void
    {
        $isDue = match ($this->settings($submission)->creationTime) {
            DoiCreationTime::Immediately => true,
            DoiCreationTime::Copyediting => in_array($submission->stage_id, [WorkflowStage::Copyediting, WorkflowStage::Production, WorkflowStage::Done], true),
            DoiCreationTime::Publication, DoiCreationTime::Never => false,
        };

        if ($isDue && $publication ??= $submission->currentPublication()->first()) {
            $this->assigner->assignTo($publication->setRelation('submission', $submission), $actor);
        }
    }

    /** A declined submission needs no DOI, unless it was published or the agency knows the DOI already. */
    private function withdraw(Submission $submission): void
    {
        $settings = $this->settings($submission);

        if ($settings->creationTime !== DoiCreationTime::Immediately || $submission->publications()->where('status', PublicationStatus::Published)->exists()) {
            return;
        }

        new DoiInventory($settings)->all($submission->load(DoiInventory::relations()))
            ->where('status', DoiStatus::Unregistered)
            ->each(fn (Doi $doi) => $doi->delete());
    }

    /** @return Collection<int, int|null> of the version and what belongs to it */
    private function doisOf(Publication $publication): Collection
    {
        return $this->copied($publication)->map(fn (DoiEntry $entry) => $entry->item->getAttribute('doi_id'));
    }

    /** @return Collection<int, DoiEntry> the version and what it consists of, as it is in the database now */
    private function copied(Publication $publication): Collection
    {
        return collect($this->items->of($publication->withoutRelations()->setRelation('submission', $publication->submission)))
            ->filter(fn (DoiEntry $entry) => $entry->sameAs !== null);
    }
}
