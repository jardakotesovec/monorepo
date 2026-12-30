<?php

namespace App\Listeners;

use App\Identifiers\KindsOfJournals;
use Illuminate\Support\Collection;
use Pkp\Core\Dois\DoiAssigner;
use Pkp\Core\Dois\DoiSettings;
use Pkp\Core\Dois\DoiUpkeep;
use Pkp\Core\Enums\DoiCreationTime;
use Pkp\Core\Enums\DoiStatus;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Events\PublicationChanged;
use Pkp\Core\Events\PublicationPublished;
use Pkp\Core\Events\PublicationUnpublished;
use Pkp\Core\Events\ReviewAssignmentChanged;
use Pkp\Core\Events\ReviewerWithdrawn;
use Pkp\Core\Events\ReviewSubmitted;
use Pkp\Core\Identifiers\IdentifiedKind;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\User;
use Pkp\Core\Review\CitableReviews;

/** Reviews change on their own, and what the agency knows of them also says which article they are about. The rest is in KeepDois. */
final readonly class KeepDoisOfReviews
{
    public function __construct(private DoiAssigner $assigner, private DoiUpkeep $upkeep) {}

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

    public function handlePublicationPublished(PublicationPublished $event): void
    {
        $this->outdateAbout($this->upkeep->versionsConcerned($event->publication));
    }

    public function handlePublicationUnpublished(PublicationUnpublished $event): void
    {
        if ($event->previousStatus === PublicationStatus::Published) {
            $this->outdateAbout($this->upkeep->versionsConcerned($event->publication));
        }
    }

    public function handlePublicationChanged(PublicationChanged $event): void
    {
        if ($event->publication->isPublished()) {
            $this->outdateAbout(collect([$event->publication]));
        }
    }

    private function reviewChanged(ReviewAssignment $review, ?User $actor): void
    {
        $settings = new DoiSettings($review->loadMissing('submission.context')->submission->context);

        if (! $settings->has(IdentifiedKind::REVIEW) || ! $review->exists) {
            return;
        }

        if (CitableReviews::includes($review)) {
            if ($settings->creationTime === DoiCreationTime::Immediately) {
                $this->assigner->assign(KindsOfJournals::ofReview($review, $review->reviewRound?->publication), $settings, $actor);
            }
        } else {
            Doi::query()->whereKey($review->doi_id)->where('status', DoiStatus::Unregistered)->delete();
        }

        if (! $this->isOnlyInternal($review)) {
            $this->upkeep->outdate([$review->doi_id]);
        }
    }

    /** Whether it was only shown or hidden, or the reviewer got thanks. The agency knows nothing of that. */
    private function isOnlyInternal(ReviewAssignment $review): bool
    {
        $changes = array_diff(array_keys($review->getChanges()), ['last_modified']);

        return $changes !== [] && array_diff($changes, ['is_review_publicly_visible', 'date_acknowledged']) === [];
    }

    /** @param Collection<int, Publication> $versions */
    private function outdateAbout(Collection $versions): void
    {
        $this->upkeep->outdate(ReviewAssignment::query()
            ->whereHas('reviewRound', fn ($rounds) => $rounds->whereIn('publication_id', $versions->pluck('publication_id')))
            ->pluck('doi_id'));
    }
}
