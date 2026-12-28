<?php

namespace App\Http\Resources\Review;

use App\Http\Resources\Publications\DataCitationResource;
use App\Http\Resources\Resource;
use App\Http\Resources\SubmissionFileResource;
use App\Models\Contributor;
use App\Models\ReviewAssignment;
use App\Models\ReviewComment;
use App\Models\ReviewerRecommendation;
use App\Queries\SubmissionFileQuery;
use App\Support\Html;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * All that a reviewer needs to answer a request and to write the review.
 *
 * Whoever declined gets no more than in the list.
 *
 * @mixin ReviewAssignment
 */
final class OwnReviewResource extends Resource
{
    use DescribesReview;

    /** @return array<array-key, mixed> that OwnReviews::describe() loads */
    public static function relations(): array
    {
        $files = fn ($files) => $files->with(SubmissionFileQuery::relations())->orderBy('submission_files.submission_file_id');

        return [
            'submission.currentPublication', 'reviewRound.publication.contributors', 'reviewRound.publication.dataCitations', 'reviewRound.publication.section', 'recommendation', 'comments', 'formResponses', 'reviewForm.elements',
            'submission.journal.reviewerRecommendations' => fn ($recommendations) => $recommendations->orderBy('reviewer_recommendation_id'),
            'files' => $files,
            'attachments' => $files,
        ];
    }

    public function toArray(Request $request): array
    {
        $summary = OwnReviewSummaryResource::describe($this->resource);

        return $this->declined
            ? $summary
            : [
                ...$summary,
                /** @var int The furthest step so far: 1 the request, 2 the guidelines, 3 the review, 4 done. */
                'step' => max(1, (int) $this->step),
                'submission' => $this->aboutSubmission(),
                'guidelines' => $this->submission->journal->review_guidelines,
                'competingInterests' => [
                    // Without a policy nobody is asked.
                    'policy' => $this->submission->journal->competing_interests->isEmpty() ? null : $this->submission->journal->competing_interests,
                    'isAnswered' => $this->competing_interests_declared,
                    'text' => filled($this->competing_interests) ? Html::clean($this->competing_interests) : null,
                ],
                'needsPrivacyConsent' => $this->date_confirmed === null && ! $this->submission->journal->privacy_statement->isEmpty(),
                'isReviewPubliclyVisible' => $this->is_review_publicly_visible,
                ...$this->review(),
                'recommendations' => $this->submission->journal->reviewerRecommendations
                    ->filter(fn (ReviewerRecommendation $option) => $option->status || $option->id === $this->reviewer_recommendation_id)
                    ->map(fn (ReviewerRecommendation $option) => ['id' => $option->id, 'title' => $option->title])
                    ->values(),
                // Null as long as they are only for those who accept.
                'files' => $this->hidesFiles() ? null : SubmissionFileResource::collection($this->files),
                'attachments' => SubmissionFileResource::collection($this->attachments),
                /** @var list<array{id: int, round: int, declinedAt: string|null, submittedAt: string|null}> */
                'previousReviews' => $this->resource->getAttribute('previous_reviews'),
            ];
    }

    private function aboutSubmission(): array
    {
        $publication = $this->reviewRound->publication ?? $this->submission->currentPublication;
        // It depends on the method of the review.
        $showsAuthors = Gate::allows('viewAuthors', $this->submission);
        // Data, funding and agencies tell as much about them as their names.
        $ifKnown = fn (mixed $value) => $showsAuthors ? $value : null;

        return [
            'title' => $publication?->fullTitle(),
            'abstract' => $publication?->abstract,
            'section' => $publication?->section?->title,
            'keywords' => $publication?->keywords,
            'subjects' => $publication?->subjects,
            'disciplines' => $publication?->disciplines,
            'authors' => $ifKnown($publication?->contributors->map(fn (Contributor $contributor) => $contributor->name())),
            'fundingStatement' => $ifKnown($publication?->funding_statement),
            'supportingAgencies' => $ifKnown($publication?->supporting_agencies),
            'dataAvailability' => $ifKnown($publication?->data_availability),
            'dataCitations' => $ifKnown($publication ? DataCitationResource::collection($publication->dataCitations) : null),
        ];
    }

    /** With the names that are used to save it. */
    private function review(): array
    {
        $text = fn (bool $forAuthor) => $this->comments->where('viewable', $forAuthor)->sortBy('comment_id')
            ->map(fn (ReviewComment $comment) => Html::clean($comment->comments))->filter()->implode("\n") ?: null;
        $content = $this->content($this->resource, forAuthor: false);

        return [
            'commentForAuthor' => $text(true),
            'commentForEditor' => $text(false),
            'form' => $content['form'],
            'recommendation' => $content['recommendation'],
        ];
    }

    private function hidesFiles(): bool
    {
        return $this->date_confirmed === null && $this->submission->journal->restrict_reviewer_file_access;
    }
}
