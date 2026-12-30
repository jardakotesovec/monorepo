<?php

namespace Pkp\Core\Http\Resources\Review;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Models\ReviewerSuggestion;
use Pkp\Core\Models\User;

/**
 * Somebody whom the authors propose. Get it from SuggestedReviewers.
 *
 * @mixin ReviewerSuggestion
 */
final class ReviewerSuggestionResource extends Resource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->resource->name(),
            ...$this->fields(),
            'email' => $this->email,
            'orcid' => $this->orcid_id,
            // Null for the authors: they do not learn who reviews.
            'outcome' => $this->resource->relationLoaded('account') ? $this->outcome($this->resource->getRelation('account')) : null,
            'can' => [
                'update' => $this->submission->isDraft() && Gate::allows('update', $this->resource),
                'delete' => $this->submission->isDraft() && Gate::allows('delete', $this->resource),
            ],
        ];
    }

    /**
     * Whether an editor has followed the suggestion, and what still has to be
     * done: without an account it has to be created, without the role it has
     * to be given.
     */
    private function outcome(?User $account): array
    {
        return [
            'approvedAt' => $this->approved_at?->toIso8601String(),
            'account' => $account ? [
                'id' => $account->id,
                'name' => $account->name(),
                // The one of the suggestion, by which the account was found.
                'email' => $account->email,
                'isReviewer' => (bool) $account->getAttribute('is_reviewer'),
                /** @var list<int> Of this submission. They can come on to a round in another way than through the suggestion. */
                'reviewRoundIds' => $account->reviewAssignments->pluck('review_round_id')->all(),
            ] : null,
        ];
    }
}
