<?php

namespace Pkp\Core\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Pkp\Core\Casts\CleanHtml;
use Pkp\Core\Enums\ReviewAssignmentStatus;
use Pkp\Core\Enums\ReviewConsideration;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Concerns\HasNotifications;
use Pkp\Core\Models\Concerns\HasSettings;

/** The request to one reviewer in one review round, and their review. */
final class ReviewAssignment extends Model
{
    use HasFactory, HasNotifications, HasSettings;

    protected $primaryKey = 'review_id';

    protected function casts(): array
    {
        return [
            'review_method' => ReviewMethod::class,
            'considered' => ReviewConsideration::class,
            'competing_interests' => CleanHtml::class,
            'stage_id' => WorkflowStage::class,
            'round' => 'integer',
            'step' => 'integer',
            'quality' => 'integer',
            'declined' => 'boolean',
            'cancelled' => 'boolean',
            'request_resent' => 'boolean',
            'reminder_was_automatic' => 'boolean',
            'competing_interests_declared' => 'boolean',
            'is_review_publicly_visible' => 'boolean',
            'date_assigned' => 'datetime',
            'date_notified' => 'datetime',
            'date_confirmed' => 'datetime',
            'date_completed' => 'datetime',
            'date_considered' => 'datetime',
            'date_acknowledged' => 'datetime',
            'date_due' => 'datetime',
            'date_response_due' => 'datetime',
            'date_cancelled' => 'datetime',
            'date_rated' => 'datetime',
            'date_reminded' => 'datetime',
            'last_modified' => 'datetime',
        ];
    }

    public static function fields(): array
    {
        return [
            Field::string('orcid_review_put_code')->hidden(),
        ];
    }

    /** Neither refused by the reviewer nor withdrawn by the editor. */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('declined', 0)->where('cancelled', 0);
    }

    /** The reviewer must not know who wrote the submission. */
    #[Scope]
    protected function hidingAuthors(Builder $query): void
    {
        $query->whereIn('review_method', array_filter(ReviewMethod::cases(), fn (ReviewMethod $method) => $method->hidesAuthor()));
    }

    /** The reviewer has not answered or not finished in time. Must say the same as status(). */
    #[Scope]
    protected function overdue(Builder $query): void
    {
        $this->active($query);
        $query->whereNull('date_completed')->where(fn (Builder $query) => $query
            ->where('date_due', '<', today())
            ->orWhere(fn (Builder $query) => $query->whereNull('date_confirmed')->where('date_response_due', '<', today())));
    }

    #[Scope]
    protected function confirmedByEditor(Builder $query): void
    {
        $query
            ->where(fn (Builder $query) => $query->whereNull('considered')->orWhereNot('considered', ReviewConsideration::Unconsidered))
            ->where(fn (Builder $query) => $query->whereNotNull('date_considered')->orWhereNotNull('date_acknowledged'));
    }

    /**
     * What the authors can read, and who wrote it: open reviews that an editor has confirmed.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function released(Builder $query): void
    {
        $query->active()->confirmedByEditor()->whereNotNull('date_completed')->where('review_method', ReviewMethod::Open);
    }

    /** @return BelongsTo<Submission, $this> */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class, 'submission_id');
    }

    /** @return BelongsTo<ReviewRound, $this> */
    public function reviewRound(): BelongsTo
    {
        return $this->belongsTo(ReviewRound::class, 'review_round_id');
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    /** @return BelongsTo<Doi, $this> */
    public function doi(): BelongsTo
    {
        return $this->belongsTo(Doi::class, 'doi_id');
    }

    /**
     * The files that the reviewer gets to see.
     *
     * @return BelongsToMany<SubmissionFile, $this>
     */
    public function files(): BelongsToMany
    {
        return $this->belongsToMany(SubmissionFile::class, 'review_files', 'review_id', 'submission_file_id');
    }

    /**
     * The files that the reviewer uploaded.
     *
     * @return MorphMany<SubmissionFile, $this>
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(SubmissionFile::class, 'owner', 'assoc_type', 'assoc_id');
    }

    /** @return BelongsTo<ReviewForm, $this> */
    public function reviewForm(): BelongsTo
    {
        return $this->belongsTo(ReviewForm::class, 'review_form_id');
    }

    /** @return HasMany<ReviewFormResponse, $this> */
    public function formResponses(): HasMany
    {
        return $this->hasMany(ReviewFormResponse::class, 'review_id');
    }

    /**
     * What the author may read of the review form, in its order.
     *
     * @return Collection<int, ReviewFormResponse>
     */
    public function answersForAuthor(): Collection
    {
        return $this->formResponses
            ->filter(fn (ReviewFormResponse $answer) => $answer->element?->included && filled($answer->response_value))
            ->sortBy('element.seq')->values();
    }

    /** @return BelongsTo<ReviewerRecommendation, $this> */
    public function recommendation(): BelongsTo
    {
        return $this->belongsTo(ReviewerRecommendation::class, 'reviewer_recommendation_id');
    }

    /** @return HasMany<ReviewComment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(ReviewComment::class, 'assoc_id');
    }

    /**
     * Who last changed the review after it was handed in.
     *
     * @return BelongsTo<User, $this>
     */
    public function lastModifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_modified_by_id');
    }

    /** An editor has signed off the review. Must say the same as the scope confirmedByEditor. */
    public function isConfirmedByEditor(): bool
    {
        return $this->considered !== ReviewConsideration::Unconsidered
            && ($this->date_considered !== null || $this->date_acknowledged !== null);
    }

    public function status(): ReviewAssignmentStatus
    {
        return match (true) {
            // Also of somebody who had declined: that was the end of it.
            $this->cancelled => ReviewAssignmentStatus::Cancelled,
            $this->declined => ReviewAssignmentStatus::Declined,
            $this->date_completed === null => $this->statusBeforeSubmission(),
            $this->considered === ReviewConsideration::Unconsidered => $this->date_acknowledged === null
                ? ReviewAssignmentStatus::Received
                : ReviewAssignmentStatus::Viewed,
            $this->date_acknowledged !== null => ReviewAssignmentStatus::Thanked,
            $this->considered?->isConfirmed() ?? false => ReviewAssignmentStatus::Complete,
            $this->considered === ReviewConsideration::Viewed => ReviewAssignmentStatus::Viewed,
            default => ReviewAssignmentStatus::Received,
        };
    }

    private function statusBeforeSubmission(): ReviewAssignmentStatus
    {
        // The day itself still counts.
        $isOver = fn (?DateTimeInterface $date) => $date !== null && $date < today();

        return match (true) {
            $this->date_confirmed === null && $isOver($this->date_response_due) => ReviewAssignmentStatus::ResponseOverdue,
            $isOver($this->date_due) => ReviewAssignmentStatus::ReviewOverdue,
            $this->date_confirmed !== null => ReviewAssignmentStatus::Accepted,
            $this->request_resent => ReviewAssignmentStatus::RequestResent,
            default => ReviewAssignmentStatus::AwaitingResponse,
        };
    }
}
