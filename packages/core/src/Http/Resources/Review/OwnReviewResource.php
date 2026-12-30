<?php

namespace Pkp\Core\Http\Resources\Review;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Http\Resources\Publications\DataCitationResource;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Http\Resources\SubmissionFileResource;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewComment;
use Pkp\Core\Models\ReviewerRecommendation;
use Pkp\Core\Queries\SubmissionFileQuery;
use Pkp\Core\Support\Html;
use Pkp\Core\Support\Localized;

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
            'submission.context.reviewerRecommendations' => fn ($recommendations) => $recommendations->orderBy('reviewer_recommendation_id'),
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
                /** @var array<string, string> */
                'guidelines' => $this->guidelines(),
                'competingInterests' => [
                    // Without a policy nobody is asked.
                    'policy' => $this->submission->context->competing_interests->isEmpty() ? null : $this->submission->context->competing_interests,
                    'isAnswered' => $this->competing_interests_declared,
                    'text' => filled($this->competing_interests) ? Html::clean($this->competing_interests) : null,
                ],
                'needsPrivacyConsent' => $this->date_confirmed === null && ! $this->submission->context->privacy_statement->isEmpty(),
                'isReviewPubliclyVisible' => $this->is_review_publicly_visible,
                ...$this->review(),
                'recommendations' => $this->submission->context->reviewerRecommendations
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

    /** Whoever reviews inside reads something else than those outside. An application with an internal review gives its contexts the field for it. */
    private function guidelines(): Localized
    {
        $context = $this->submission->context;

        return $this->stage_id === WorkflowStage::InternalReview ? $context->getAttribute('internal_review_guidelines') : $context->review_guidelines;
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
            'section' => $publication?->section?->name(),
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
        return $this->date_confirmed === null && $this->submission->context->restrict_reviewer_file_access;
    }
}
