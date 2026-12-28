<?php

namespace App\Models;

use App\Enums\ReviewRoundStatus;
use App\Enums\WorkflowStage;
use App\Fields\Field;
use App\Models\Concerns\HasNotifications;
use App\Models\Concerns\HasSettings;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** One pass of review. A submission can go through several, `round` counts them. */
final class ReviewRound extends Model
{
    use HasFactory, HasNotifications, HasSettings;

    protected $primaryKey = 'review_round_id';

    protected function casts(): array
    {
        return [
            'stage_id' => WorkflowStage::class,
            'round' => 'integer',
            'status' => ReviewRoundStatus::class,
        ];
    }

    public static function fields(): array
    {
        return [
            Field::boolean('is_author_response_requested')->default(false)->readOnly(),
            Field::dateTime('date_author_response_requested')->readOnly(),
        ];
    }

    /** @return BelongsTo<Submission, $this> */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class, 'submission_id');
    }

    /** @return BelongsTo<Publication, $this> */
    public function publication(): BelongsTo
    {
        return $this->belongsTo(Publication::class, 'publication_id');
    }

    /**
     * The files for review, the revisions and what reviewers attached.
     *
     * @return BelongsToMany<SubmissionFile, $this>
     */
    public function files(): BelongsToMany
    {
        return $this->belongsToMany(SubmissionFile::class, 'review_round_files', 'review_round_id', 'submission_file_id')
            ->withPivot('submission_id', 'stage_id');
    }

    /** @return HasMany<Decision, $this> */
    public function decisions(): HasMany
    {
        return $this->hasMany(Decision::class, 'review_round_id');
    }

    /** @return HasOne<ReviewRoundAuthorResponse, $this> */
    public function authorResponse(): HasOne
    {
        return $this->hasOne(ReviewRoundAuthorResponse::class, 'review_round_id');
    }

    /** @return HasMany<ReviewAssignment, $this> */
    public function reviewAssignments(): HasMany
    {
        return $this->hasMany(ReviewAssignment::class, 'review_round_id');
    }

    /** @return HasMany<ReviewAssignment, $this> those that the authors can read */
    public function releasedReviews(): HasMany
    {
        return $this->reviewAssignments()->released()->orderBy('review_id');
    }
}
