<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Pkp\Core\Decisions\AsDecision;
use Pkp\Core\Decisions\DecisionRules;
use Pkp\Core\Decisions\Decisions;
use Pkp\Core\Enums\WorkflowStage;

/**
 * A decision or recommendation of an editor on a submission.
 *
 * It belongs to a review round only if it was taken in the review stage, and is
 * deleted together with the round.
 */
final class Decision extends Model
{
    use HasFactory;

    public const CREATED_AT = 'date_decided';

    public const UPDATED_AT = null;

    public $timestamps = true;

    protected $table = 'edit_decisions';

    protected $primaryKey = 'edit_decision_id';

    protected function casts(): array
    {
        return [
            'decision' => AsDecision::class,
            'stage_id' => WorkflowStage::class,
            'round' => 'integer',
            'date_decided' => 'datetime',
        ];
    }

    public function rules(): DecisionRules
    {
        return app(Decisions::class)->rulesOf($this->decision);
    }

    /** Only recommendations, or with false only decisions proper. */
    #[Scope]
    protected function recommendations(Builder $query, bool $recommendations = true): void
    {
        $query->whereIn('decision', app(Decisions::class)->recommendations(), not: ! $recommendations);
    }

    /** The latest first. Several decisions can have the same second. */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('date_decided')->orderByDesc('edit_decision_id');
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
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'editor_id');
    }
}
