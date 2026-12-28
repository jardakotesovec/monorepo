<?php

namespace App\Http\Resources\Review;

use App\Enums\ReviewRoundStatus;
use App\Http\Resources\Resource;
use App\Models\ReviewAssignment;
use App\Models\ReviewRound;
use App\Models\User;
use App\Review\AuthorResponseRules;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/**
 * A round of review. Get it from ReviewRoundQuery, which loads what is needed.
 *
 * @mixin ReviewRound
 */
final class ReviewRoundResource extends Resource
{
    /** @param  Collection<int, User>  $authors  who work with the submission now, not when the round was */
    public function __construct(ReviewRound $round, private readonly ReviewRoundStatus $status, private readonly bool $isCurrent, private readonly Collection $authors)
    {
        parent::__construct($round);
    }

    public function toArray(Request $request): array
    {
        $managesReviews = Gate::allows('manageReviews', $this->resource);
        $viewsAuthors = Gate::allows('viewAuthors', $this->submission);
        $canAssign = $managesReviews && $this->isCurrent && $this->submission->isInReview();

        return [
            'id' => $this->id,
            'round' => $this->round,
            // When the first reviewer was asked.
            'openedAt' => $managesReviews ? $this->reviewAssignments->min('date_assigned')?->toIso8601String() : null,
            'publicationId' => $this->publication_id,
            /** @var bool */
            'isCurrent' => $this->isCurrent,
            'status' => $this->enum($this->status),
            'statusText' => __($this->status->label(forAuthor: ! $request->user()->accessTo($this->submission)->isEditorial())),
            // At some time in this round, whatever was decided later.
            'wereRevisionsRequested' => (bool) $this->resource->getAttribute('asked_for_revisions'),
            // Authors do not learn how many reviewers there are.
            'reviews' => $managesReviews ? $this->reviews() : null,
            'authorResponse' => [
                // Who gets the request, for those who manage the reviews.
                'authors' => $managesReviews && $viewsAuthors
                    ? $this->authors->map(fn (User $author) => ['id' => $author->id, 'name' => $author->name()])
                    : null,
                /** @var string|null */
                'requestedAt' => $this->is_author_response_requested ? $this->date_author_response_requested?->toIso8601String() : null,
                'submittedAt' => $this->authorResponse?->created_at?->toIso8601String(),
                'submittedBy' => $viewsAuthors ? $this->authorResponse?->user->name() : null,
                'isConfirmed' => $this->authorResponse?->isConfirmed() ?? false,
            ],
            'can' => [
                'assignReviewer' => $canAssign,
                'createReviewer' => $canAssign && Gate::allows('createReviewer', [ReviewAssignment::class, $this->submission]),
                'manageAuthorResponse' => Gate::allows('manageAuthorResponse', $this->resource),
                'requestAuthorResponse' => Gate::allows('manageAuthorResponse', $this->resource) && AuthorResponseRules::canRequest($this->resource),
                'submitAuthorResponse' => Gate::allows('respond', $this->resource) && AuthorResponseRules::canRespond($this->resource, $this->status),
            ],
        ];
    }

    /** @return array<string, int> */
    private function reviews(): array
    {
        $active = $this->reviewAssignments->reject(fn (ReviewAssignment $review) => $review->declined || $review->cancelled);

        return [
            'active' => $active->count(),
            'submitted' => $active->whereNotNull('date_completed')->count(),
            'confirmed' => AuthorResponseRules::confirmedReviews($this->resource),
            // As many as the journal wants, 0 if it does not say.
            'required' => $this->submission->journal->num_reviews_per_submission,
        ];
    }
}
