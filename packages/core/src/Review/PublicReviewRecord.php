<?php

namespace Pkp\Core\Review;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Pkp\Core\Enums\RecommendationType;
use Pkp\Core\Models\ReviewAssignment;

/** What readers can know about the peer review of a work. */
final readonly class PublicReviewRecord
{
    /**
     * @param  Collection<int, PublicReviewRound>  $rounds  the first one first
     * @param  bool  $hasBegun  a published version was sent out for review
     * @param  bool  $isComplete  all is reviewed that the published versions were sent out for
     * @param  CarbonImmutable|null  $completionDate  null if it is not
     */
    public function __construct(
        public Collection $rounds,
        public bool $hasBegun,
        public bool $isComplete,
        public ?CarbonImmutable $completionDate,
    ) {}

    /**
     * How many reviewers advised what. Somebody who took part in several rounds
     * counts with the last one.
     *
     * @return list<array{type: RecommendationType, count: int}>
     */
    public function recommendations(): array
    {
        $counts = $this->rounds->flatMap->reviews
            ->keyBy('reviewer_id')
            ->countBy(fn (ReviewAssignment $review) => $review->recommendation->type->value ?? 0);

        return array_values(array_filter(array_map(
            fn (RecommendationType $type) => ['type' => $type, 'count' => $counts[$type->value] ?? 0],
            RecommendationType::cases(),
        ), fn (array $entry) => $entry['count'] > 0));
    }

    /**
     * The same reviews by who wrote them. Reviewers who are not named stay apart, because it is not public
     * which of these reviews are of the same person.
     *
     * @return Collection<int, array<int, array{round: PublicReviewRound, review: ReviewAssignment}>>
     */
    public function byReviewer(): Collection
    {
        return $this->rounds
            ->flatMap(fn (PublicReviewRound $round) => $round->reviews->map(fn (ReviewAssignment $review) => ['round' => $round, 'review' => $review]))
            ->groupBy(fn (array $entry) => $entry['review']->review_method->hidesReviewer() ? "review-{$entry['review']->id}" : $entry['review']->reviewer_id)
            ->map(fn (Collection $entries) => $entries->values()->all())
            ->values();
    }
}
