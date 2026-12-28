<?php

namespace App\Models;

use App\Enums\PaymentType;
use App\Enums\SubmissionStatus;
use App\Enums\WorkflowStage;
use App\Fields\Field;
use App\Models\Concerns\HasNotifications;
use App\Models\Concerns\HasSettings;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * A manuscript on its way through the workflow. What it says is in its
 * publications: one per version.
 */
final class Submission extends Model
{
    use HasFactory, HasNotifications, HasSettings;

    protected $primaryKey = 'submission_id';

    protected function casts(): array
    {
        return [
            'date_last_activity' => 'datetime',
            'date_submitted' => 'datetime',
            'last_modified' => 'datetime',
            'stage_id' => WorkflowStage::class,
            'status' => SubmissionStatus::class,
            'work_type' => 'integer',
        ];
    }

    public static function fields(): array
    {
        return [
            Field::html('comments_for_the_editors'),
        ];
    }

    // Content

    /** @return BelongsTo<Journal, $this> */
    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class, 'context_id');
    }

    /** @return HasMany<Publication, $this> */
    public function publications(): HasMany
    {
        return $this->hasMany(Publication::class, 'submission_id')->chaperone('submission');
    }

    /** @return BelongsTo<Publication, $this> */
    public function currentPublication(): BelongsTo
    {
        return $this->belongsTo(Publication::class, 'current_publication_id');
    }

    /** Loads all versions in their order. The current version is one of them, so that it is not loaded twice. */
    public function loadVersions(): self
    {
        $this->loadMissing(['publications' => fn (Relation $publications) => $publications->getQuery()->versionOrder()]);

        return $this->setRelation('currentPublication', $this->publications->find($this->current_publication_id));
    }

    /** @return HasMany<Funder, $this> */
    public function funders(): HasMany
    {
        return $this->hasMany(Funder::class, 'submission_id')->chaperone('submission')->orderBy('seq')->orderBy('funder_id');
    }

    /** @return HasMany<SubmissionFile, $this> */
    public function files(): HasMany
    {
        return $this->hasMany(SubmissionFile::class, 'submission_id')->chaperone('submission');
    }

    /** @return HasMany<LibraryFile, $this> */
    public function libraryFiles(): HasMany
    {
        return $this->hasMany(LibraryFile::class, 'submission_id')->chaperone('submission');
    }

    /** @return HasMany<SubmissionFulltext, $this> */
    public function fulltexts(): HasMany
    {
        return $this->hasMany(SubmissionFulltext::class, 'submission_id');
    }

    // Workflow

    /** @return HasMany<StageAssignment, $this> */
    public function stageAssignments(): HasMany
    {
        return $this->hasMany(StageAssignment::class, 'submission_id');
    }

    /** @return HasMany<ReviewRound, $this> */
    public function reviewRounds(): HasMany
    {
        return $this->hasMany(ReviewRound::class, 'submission_id');
    }

    /**
     * The latest one.
     *
     * @return HasOne<ReviewRound, $this>
     */
    public function currentReviewRound(): HasOne
    {
        return $this->hasOne(ReviewRound::class, 'submission_id')->ofMany(['round' => 'max', 'review_round_id' => 'max']);
    }

    /** @return HasMany<ReviewAssignment, $this> */
    public function reviewAssignments(): HasMany
    {
        return $this->hasMany(ReviewAssignment::class, 'submission_id');
    }

    /** @return HasMany<ReviewerSuggestion, $this> */
    public function reviewerSuggestions(): HasMany
    {
        return $this->hasMany(ReviewerSuggestion::class, 'submission_id');
    }

    /** @return HasMany<Decision, $this> */
    public function decisions(): HasMany
    {
        return $this->hasMany(Decision::class, 'submission_id');
    }

    /**
     * Tasks and discussions.
     *
     * @return MorphMany<EditorialTask, $this>
     */
    public function tasks(): MorphMany
    {
        return $this->morphMany(EditorialTask::class, 'submission', 'assoc_type', 'assoc_id');
    }

    /**
     * Notes of the editors. Messages in discussions belong to the task.
     *
     * @return MorphMany<Note, $this>
     */
    public function notes(): MorphMany
    {
        return $this->morphMany(Note::class, 'owner', 'assoc_type', 'assoc_id');
    }

    // History

    /**
     * What happened to the submission itself. Files and tasks have entries of their own.
     *
     * @return MorphMany<EventLogEntry, $this>
     */
    public function eventLog(): MorphMany
    {
        return $this->morphMany(EventLogEntry::class, 'owner', 'assoc_type', 'assoc_id');
    }

    /** @return MorphMany<EmailLogEntry, $this> */
    public function emailLog(): MorphMany
    {
        return $this->morphMany(EmailLogEntry::class, 'owner', 'assoc_type', 'assoc_id');
    }

    // Usage and payments

    /** @return HasMany<SubmissionMetric, $this> */
    public function metrics(): HasMany
    {
        return $this->hasMany(SubmissionMetric::class, 'submission_id');
    }

    /**
     * What authors and readers paid for the article.
     *
     * @return HasMany<CompletedPayment, $this>
     */
    public function completedPayments(): HasMany
    {
        return $this->hasMany(CompletedPayment::class, 'assoc_id')
            ->whereIn('payment_type', PaymentType::forItem(self::class));
    }

    // State

    /** @return list<string> the languages in which it can be described, its own first */
    public function metadataLocales(): array
    {
        return array_values(array_unique([$this->locale, ...$this->journal->submissionMetadataLocales()]));
    }

    /** Started, but not handed in by the author yet. */
    public function isDraft(): bool
    {
        return $this->submission_progress !== '';
    }

    /** Must say the same as isInReview(). */
    #[Scope]
    protected function inReview(Builder $query): void
    {
        $query->where('status', SubmissionStatus::Queued)->where('stage_id', WorkflowStage::Review);
    }

    /** Reviewers can still work: it is neither declined nor in another stage. */
    public function isInReview(): bool
    {
        return $this->status === SubmissionStatus::Queued && $this->stage_id === WorkflowStage::Review;
    }
}
