<?php

namespace App\Http\Resources\Review;

use App\Http\Resources\Resource;
use App\Models\Contributor;
use App\Models\ReviewAssignment;
use App\Models\ReviewComment;
use App\Models\ReviewFormResponse;
use App\Models\ReviewRoundAuthorResponse;
use App\Models\User;
use App\Review\PublicReviewRecord;
use App\Review\PublicReviewRound;
use App\Support\Html;
use Illuminate\Http\Request;

/**
 * What readers can know about the peer review of an article. Texts are clean HTML, as other sites may show them.
 *
 * @mixin PublicReviewRecord
 */
final class PublicReviewRecordResource extends Resource
{
    public function toArray(Request $request): array
    {
        return [
            'hasBegun' => $this->hasBegun,
            'isComplete' => $this->isComplete,
            'completionDate' => $this->completionDate?->toDateString(),
            'recommendations' => array_map(fn (array $entry) => [
                'type' => $this->enum($entry['type']),
                'label' => $entry['type']->label(),
                /** @var int */
                'count' => $entry['count'],
            ], $this->resource->recommendations()),
            'rounds' => $this->rounds->map(fn (PublicReviewRound $round) => [
                'number' => $round->number,
                'publicationId' => $round->version->id,
                'reviews' => $round->reviews->map($this->review(...)),
                'authorResponse' => $round->response ? $this->authorResponse($round->response) : null,
            ]),
        ];
    }

    /** @return array<string, mixed> */
    private function review(ReviewAssignment $review): array
    {
        $isNamed = ! $review->review_method->hidesReviewer();

        return [
            'id' => $review->id,
            'completionDate' => $review->date_completed->toDateString(),
            'recommendation' => $review->recommendation ? [
                'type' => $this->enum($review->recommendation->type),
                'label' => $review->recommendation->type?->label(),
            ] : null,
            'doi' => $review->doi?->doi,
            'comments' => $review->comments->map(fn (ReviewComment $comment) => Html::clean($comment->comments)),
            'answers' => $review->answersForAuthor()->map(fn (ReviewFormResponse $answer) => [
                'question' => Html::clean((string) $answer->element->question),
                'answers' => is_string($answer->response_value)
                    ? [Html::clean($answer->response_value)]
                    : array_map(Html::inline(...), $answer->element->chosen($answer->response_value)),
            ]),
            // Null if the review was anonymous. What somebody declares can tell who it is, too.
            'reviewer' => $isNamed ? [
                ...$this->person($review->reviewer),
                'affiliation' => $review->reviewer->affiliation,
                'hasDeclaredCompetingInterests' => (bool) $review->competing_interests_declared,
                'competingInterests' => $review->competing_interests_declared ? Html::clean($review->competing_interests) : null,
            ] : null,
        ];
    }

    /** @return array<string, mixed> */
    private function authorResponse(ReviewRoundAuthorResponse $response): array
    {
        return [
            'text' => Html::clean((string) $response->text),
            'responseDate' => $response->created_at->toDateString(),
            'contributors' => $response->contributors->map($this->person(...)),
        ];
    }

    /** @return array{name: string, orcid: string|null, isOrcidVerified: bool} */
    private function person(User|Contributor $person): array
    {
        return [
            'name' => $person->name(),
            'orcid' => $person->orcid,
            'isOrcidVerified' => (bool) $person->is_orcid_verified,
        ];
    }
}
