<?php

namespace App\Http\Resources\Review;

use App\Http\Resources\Resource;
use App\Models\ReviewAssignment;
use Illuminate\Http\Request;

/**
 * A review that the authors can read. Only open ones are released, so it can
 * say who wrote it.
 *
 * @mixin ReviewAssignment
 */
final class ReleasedReviewResource extends Resource
{
    use DescribesReview;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reviewRoundId' => $this->review_round_id,
            'round' => $this->round,
            'reviewerName' => $this->reviewer->name(),
            'submittedAt' => $this->date_completed->toIso8601String(),
            ...$this->content($this->resource, forAuthor: true),
        ];
    }
}
