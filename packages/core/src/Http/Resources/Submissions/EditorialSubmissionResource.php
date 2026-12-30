<?php

namespace Pkp\Core\Http\Resources\Submissions;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Pkp\Core\Access\SubmissionPermission;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\StageAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Review\AuthorResponseRules;
use Pkp\Core\Submissions\EditorialNotices;

/**
 * A submission in the list of an editor. EditorialSubmissions loads what is needed.
 *
 * @mixin Submission
 */
final class EditorialSubmissionResource extends Resource
{
    protected array $abilities = ['view', 'update', 'delete', 'viewWorkflow'];

    public function toArray(Request $request): array
    {
        $isWaiting = ! $this->resource->isDraft() && $this->stage_id !== WorkflowStage::Done;

        return [
            ...SubmissionSummaryResource::describe($this->resource),
            // Null when nobody has to do anything any more, or not yet.
            'daysInStage' => $isWaiting ? $this->daysSince($this->resource->getAttribute('stage_entered_at') ?? $this->date_submitted) : null,
            'daysInactive' => $this->daysSince($this->date_last_activity),
            'editors' => $this->stageAssignments
                ->filter(fn (StageAssignment $assignment) => $assignment->userGroup->role_id->decides())
                ->unique('user_id')
                ->map(fn (StageAssignment $assignment) => [
                    'id' => $assignment->user_id,
                    'name' => $assignment->user->name(),
                    'recommendOnly' => $assignment->recommend_only,
                ])
                ->values(),
            'reviews' => $this->stage_id->isReview() && $this->currentReviewRound && Gate::allows('manageReviews', $this->currentReviewRound)
                ? $this->reviews($request, $this->currentReviewRound)
                : null,
            // What to do next.
            'notices' => new EditorialNotices($request->user())->of($this->resource),
            ...$this->can(),
        ];
    }

    /** Of the present round. */
    private function reviews(Request $request, ReviewRound $round): array
    {
        $knowsReviewers = $request->user()->accessTo($this->resource)->has(SubmissionPermission::ViewReviewerIdentity);
        $active = $round->reviewAssignments->reject(fn (ReviewAssignment $review) => $review->declined || $review->cancelled);

        return [
            'active' => $active->count(),
            'submitted' => $active->whereNotNull('date_completed')->count(),
            'confirmed' => AuthorResponseRules::confirmedReviews($round),
            // As many as the context wants, 0 if it does not say.
            'required' => $this->context->num_reviews_per_submission,
            'assignments' => $round->reviewAssignments->map(fn (ReviewAssignment $review) => [
                'id' => $review->id,
                'reviewer' => $knowsReviewers ? ['id' => $review->reviewer_id, 'name' => $review->reviewer->name()] : null,
                'status' => $this->enum($review->status()),
                'reviewMethod' => $this->enum($review->review_method),
                'assignedAt' => ($review->date_notified ?? $review->date_assigned)?->toIso8601String(),
                'answeredAt' => $review->date_confirmed?->toIso8601String(),
                'responseDueDate' => $review->date_response_due?->toDateString(),
                'dueDate' => $review->date_due?->toDateString(),
                'submittedAt' => $review->date_completed?->toIso8601String(),
                'confirmedAt' => $review->isConfirmedByEditor() ? $review->date_considered?->toIso8601String() : null,
                'cancelledAt' => $review->cancelled ? $review->date_cancelled?->toIso8601String() : null,
                'recommendation' => $review->date_completed && $review->recommendation ? [
                    'title' => $review->recommendation->title,
                    'type' => $this->enum($review->recommendation->type),
                ] : null,
            ]),
        ];
    }

    private function daysSince(?CarbonImmutable $date): ?int
    {
        return $date === null ? null : (int) $date->startOfDay()->diffInDays(today());
    }
}
