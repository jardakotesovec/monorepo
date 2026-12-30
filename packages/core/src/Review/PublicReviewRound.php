<?php

namespace Pkp\Core\Review;

use Illuminate\Support\Collection;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRoundAuthorResponse;

/** A round of the public record: the reviews that everybody can read, and what the authors answered. */
final readonly class PublicReviewRound
{
    /**
     * @param  int  $number  counts the public rounds only, so that nothing tells of others
     * @param  Collection<int, ReviewAssignment>  $reviews
     */
    public function __construct(
        public int $number,
        public Publication $version,
        public Collection $reviews,
        public ?ReviewRoundAuthorResponse $response,
    ) {}
}
