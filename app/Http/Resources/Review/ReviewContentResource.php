<?php

namespace App\Http\Resources\Review;

use App\Http\Resources\Resource;
use App\Models\ReviewAssignment;
use App\Models\ReviewerRecommendation;
use App\Support\Html;
use Illuminate\Http\Request;

/**
 * What the reviewer wrote, for the editors. A review that was not submitted has
 * what the reviewer has saved so far. The attached files are at
 * …/files?reviewAssignmentId=.
 *
 * @mixin ReviewAssignment
 */
final class ReviewContentResource extends Resource
{
    use DescribesReview;

    /** What has to be loaded. */
    public const array RELATIONS = ['submission.journal.reviewerRecommendations', 'comments', 'formResponses', 'recommendation', 'reviewForm.elements', 'lastModifiedBy'];

    public function toArray(Request $request): array
    {
        return [
            'reviewAssignmentId' => $this->id,
            'isSubmitted' => $this->date_completed !== null,
            ...$this->content($this->resource, forAuthor: false),
            'competingInterests' => [
                // Without a policy of the journal nobody is asked.
                'isAsked' => ! $this->submission->journal->competing_interests->isEmpty(),
                'isAnswered' => $this->competing_interests_declared,
                'text' => filled($this->competing_interests) ? Html::clean($this->competing_interests) : null,
            ],
            // Those that can be chosen: a recommendation that is not offered any more stays where it was given.
            'recommendations' => $this->submission->journal->reviewerRecommendations
                ->filter(fn (ReviewerRecommendation $option) => $option->status || $option->id === $this->reviewer_recommendation_id)
                ->map(fn (ReviewerRecommendation $option) => ['id' => $option->id, 'title' => $option->title])
                ->values(),
            'lastModifiedBy' => $this->lastModifiedBy?->name(),
            'lastModifiedAt' => $this->lastModifiedBy ? $this->last_modified?->toIso8601String() : null,
        ];
    }
}
