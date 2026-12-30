<?php

namespace Pkp\Core\Http\Resources\Review;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Pkp\Core\Access\SubmissionPermission;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Review\ReviewAction;

/**
 * A review as the editors follow it. For its text see ReviewContentResource.
 *
 * @mixin ReviewAssignment
 */
final class ReviewAssignmentResource extends Resource
{
    protected array $abilities = ['update', 'editReview'];

    /** What has to be loaded. */
    public const array RELATIONS = ['submission.context', 'reviewer.memberships.userGroup', 'recommendation', 'files', 'reviewForm'];

    public function toArray(Request $request): array
    {
        $isSubmitted = $this->date_completed !== null;

        return [
            'id' => $this->id,
            'submissionId' => $this->submission_id,
            'reviewRoundId' => $this->review_round_id,
            'stage' => $this->enum($this->stage_id),
            'round' => $this->round,
            'reviewer' => $this->reviewer($request),
            'status' => $this->enum($this->resource->status()),
            'reviewMethod' => $this->enum($this->review_method),
            'isReviewPubliclyVisible' => $this->is_review_publicly_visible,
            'reviewFormId' => $this->review_form_id,
            // It is not among those for new reviews when it was switched off.
            'reviewForm' => $this->reviewForm ? ['id' => $this->reviewForm->id, 'title' => $this->reviewForm->title] : null,
            /** @var list<int> */
            'fileIds' => $this->files->pluck('submission_file_id'),
            'responseDueDate' => $this->date_response_due?->toDateString(),
            'dueDate' => $this->date_due?->toDateString(),
            // The history, as far as it has come.
            'assignedAt' => ($this->date_notified ?? $this->date_assigned)?->toIso8601String(),
            'remindedAt' => $this->date_reminded?->toIso8601String(),
            'wasRemindedAutomatically' => $this->date_reminded !== null && $this->reminder_was_automatic,
            'answeredAt' => $this->date_confirmed?->toIso8601String(),
            'isDeclined' => $this->declined,
            'cancelledAt' => $this->cancelled ? $this->date_cancelled?->toIso8601String() : null,
            'submittedAt' => $this->date_completed?->toIso8601String(),
            'confirmedAt' => $this->resource->isConfirmedByEditor() ? $this->date_considered?->toIso8601String() : null,
            // Gone while the review waits to be confirmed again.
            'thankedAt' => $this->resource->isConfirmedByEditor() ? $this->date_acknowledged?->toIso8601String() : null,
            'isConfirmed' => $isSubmitted && $this->resource->isConfirmedByEditor(),
            'recommendation' => $isSubmitted && $this->recommendation ? [
                'id' => $this->recommendation->id,
                'title' => $this->recommendation->title,
                'type' => $this->enum($this->recommendation->type),
            ] : null,
            'hasCompetingInterests' => filled($this->competing_interests),
            'rating' => $this->quality,
            'availableActions' => ReviewAction::availableTo($request->user(), $this->resource),
            ...$this->can(),
        ];
    }

    /** Null for somebody who must not know. */
    private function reviewer(Request $request): ?array
    {
        return $request->user()->accessTo($this->submission)->has(SubmissionPermission::ViewReviewerIdentity) ? [
            'id' => $this->reviewer->id,
            'name' => $this->reviewer->name(),
            ...Gate::allows('viewDetails', $this->reviewer) ? ['email' => $this->reviewer->email] : [],
            'affiliation' => $this->reviewer->affiliation,
            'orcid' => $this->reviewer->orcid,
            'isOrcidVerified' => (bool) $this->reviewer->is_orcid_verified,
            'can' => [
                'impersonate' => Gate::allows('impersonate', $this->reviewer),
                'viewEditorialNotes' => Gate::allows('viewEditorialNotes', $this->reviewer),
            ],
        ] : null;
    }
}
