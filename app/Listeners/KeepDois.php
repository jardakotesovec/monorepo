<?php

namespace App\Listeners;

use App\Dois\CitableReviews;
use App\Dois\DoiAssigner;
use App\Dois\DoiInventory;
use App\Dois\DoiSettings;
use App\Enums\DecisionType;
use App\Enums\DoiCreationTime;
use App\Enums\DoiStatus;
use App\Enums\DoiType;
use App\Enums\PublicationStatus;
use App\Enums\WorkflowStage;
use App\Events\DecisionRecorded;
use App\Events\IssueChanged;
use App\Events\IssueCreated;
use App\Events\IssueDeleted;
use App\Events\IssuePublished;
use App\Events\IssueUnpublished;
use App\Events\PublicationChanged;
use App\Events\PublicationDeleted;
use App\Events\PublicationPublished;
use App\Events\PublicationScheduled;
use App\Events\PublicationUnpublished;
use App\Events\PublicationVersionCreated;
use App\Events\ReviewAssignmentChanged;
use App\Events\ReviewerWithdrawn;
use App\Events\ReviewSubmitted;
use App\Events\SubmissionDeleted;
use App\Events\SubmissionSubmitted;
use App\Models\Doi;
use App\Models\Galley;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\ReviewAssignment;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Gives out DOIs at the time that the journal has chosen, and notes when what
 * the registration agency knows is out of date.
 *
 * What cannot get a DOI is found in the list of DOIs. It never keeps anybody
 * from their work.
 */
final readonly class KeepDois
{
    public function __construct(private DoiAssigner $assigner) {}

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
            $event->decision->decision->isRecommendation() => null,
            default => $this->assignIfDue($submission, $event->decision->editor),
        };
    }

    public function handlePublicationPublished(PublicationPublished $event): void
    {
        $publication = $event->publication;
        $settings = $this->settings($publication->submission);

        if ($settings->creationTime !== DoiCreationTime::Never) {
            $this->assigner->assignTo($publication, $event->actor);
        }

        $this->publicationIsNews($publication, $settings);
    }

    /** Its DOI may be printed with the issue. */
    public function handlePublicationScheduled(PublicationScheduled $event): void
    {
        if ($this->settings($event->publication->submission)->creationTime !== DoiCreationTime::Never) {
            $this->assigner->assignTo($event->publication, $event->actor);
        }
    }

    public function handleIssueCreated(IssueCreated $event): void
    {
        if (new DoiSettings($event->issue->loadMissing('journal')->journal)->creationTime === DoiCreationTime::Immediately) {
            $this->assigner->assignToIssue($event->issue, $event->actor);
        }
    }

    public function handleIssuePublished(IssuePublished $event): void
    {
        if (new DoiSettings($event->issue->journal)->creationTime !== DoiCreationTime::Never) {
            $this->assigner->assignToIssue($event->issue, $event->actor);
        }

        $this->outdate([$event->issue->doi_id]);
    }

    // Keep up to date

    public function handlePublicationUnpublished(PublicationUnpublished $event): void
    {
        if ($event->previousStatus === PublicationStatus::Published) {
            $this->publicationIsNews($event->publication, $this->settings($event->publication->submission));
        }
    }

    public function handlePublicationChanged(PublicationChanged $event): void
    {
        $publication = $event->publication;
        $settings = $this->settings($publication->submission);

        // Galleys come one by one.
        if ($settings->creationTime === DoiCreationTime::Immediately && ! $settings->isManual() && ! $publication->submission->isDraft()) {
            $publication->galleys()->whereNull('doi_id')->get()
                ->each(fn (Galley $galley) => $this->assigner->assign($galley->setRelation('publication', $publication), $settings, $event->actor));
        }

        if ($publication->isPublished()) {
            $this->outdate($this->doisOf($publication));
        }
    }

    public function handleIssueChanged(IssueChanged $event): void
    {
        $this->outdate([$event->issue->doi_id]);
    }

    public function handleIssueUnpublished(IssueUnpublished $event): void
    {
        $this->outdate([$event->issue->doi_id]);
    }

    public function handleReviewSubmitted(ReviewSubmitted $event): void
    {
        $this->reviewChanged($event->review, $event->actor);
    }

    public function handleReviewAssignmentChanged(ReviewAssignmentChanged $event): void
    {
        $this->reviewChanged($event->review, $event->actor);
    }

    public function handleReviewerWithdrawn(ReviewerWithdrawn $event): void
    {
        $this->reviewChanged($event->review, $event->actor);
    }

    // Remove

    public function handlePublicationDeleted(PublicationDeleted $event): void
    {
        $this->deleteUnused($event->publication->submission->journal);
    }

    public function handleSubmissionDeleted(SubmissionDeleted $event): void
    {
        $this->deleteUnused($event->submission->loadMissing('journal')->journal);
    }

    public function handleIssueDeleted(IssueDeleted $event): void
    {
        $this->deleteUnused($event->issue->loadMissing('journal')->journal);
    }

    private function settings(Submission $submission): DoiSettings
    {
        return new DoiSettings($submission->loadMissing('journal')->journal);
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

        new DoiInventory($settings)->all($submission->load(DoiInventory::RELATIONS))
            ->where('status', DoiStatus::Unregistered)
            ->each(fn (Doi $doi) => $doi->delete());
    }

    /** It was published or taken offline. */
    private function publicationIsNews(Publication $publication, DoiSettings $settings): void
    {
        $versions = $publication->submission->publications()->where('status', PublicationStatus::Published)->whereKeyNot($publication->id)->get();
        $family = $settings->family($publication);

        // The DOIs of the other versions say which version is newer.
        $isOnlyOneWithItsDoi = $settings->versioned && ! $versions->contains(fn (Publication $version) => $settings->family($version) === $family);

        $this->outdate($isOnlyOneWithItsDoi
            ? $versions->push($publication)->flatMap($this->doisOf(...))
            : $this->doisOf($publication));
    }

    private function reviewChanged(ReviewAssignment $review, ?User $actor): void
    {
        $settings = $this->settings($review->loadMissing('submission')->submission);

        if (! $settings->has(DoiType::Review) || ! $review->exists) {
            return;
        }

        if (CitableReviews::includes($review)) {
            if ($settings->creationTime === DoiCreationTime::Immediately) {
                $this->assigner->assign($review, $settings, $actor);
            }
        } else {
            Doi::query()->whereKey($review->doi_id)->where('status', DoiStatus::Unregistered)->delete();
        }

        if (! $this->isOnlyInternal($review)) {
            $this->outdate([$review->doi_id]);
        }
    }

    /** Whether it was only shown or hidden, or the reviewer got thanks. The agency knows nothing of that. */
    private function isOnlyInternal(ReviewAssignment $review): bool
    {
        $changes = array_diff(array_keys($review->getChanges()), ['last_modified']);

        return $changes !== [] && array_diff($changes, ['is_review_publicly_visible', 'date_acknowledged']) === [];
    }

    /** @return Collection<int, int|null> of the version, its galleys and the reviews about it */
    private function doisOf(Publication $publication): Collection
    {
        return collect([$publication->doi_id])
            ->merge($publication->galleys()->toBase()->pluck('doi_id'))
            ->merge(ReviewAssignment::query()->toBase()
                ->join('review_rounds', 'review_rounds.review_round_id', 'review_assignments.review_round_id')
                ->where('review_rounds.publication_id', $publication->id)
                ->pluck('doi_id'));
    }

    /** @param iterable<int|null> $doiIds */
    private function outdate(iterable $doiIds): void
    {
        Doi::query()->whereKey(collect($doiIds)->filter()->all())
            ->whereIn('status', [DoiStatus::Submitted, DoiStatus::Registered])
            ->update(['status' => DoiStatus::Stale]);
    }

    private function deleteUnused(Journal $journal): void
    {
        $journal->dois()->getQuery()
            ->where('status', DoiStatus::Unregistered)
            ->whereDoesntHave('publications')
            ->whereDoesntHave('galleys')
            ->whereDoesntHave('issue')
            ->whereDoesntHave('reviewAssignment')
            ->delete();
    }
}
