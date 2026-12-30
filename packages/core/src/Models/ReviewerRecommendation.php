<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Pkp\Core\Enums\RecommendationType;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Concerns\HasSettings;

/** An advice that reviewers of a context can give, e.g. "Accept". `status` says whether it is offered. */
final class ReviewerRecommendation extends Model
{
    use HasFactory, HasSettings;

    public $timestamps = true;

    protected $primaryKey = 'reviewer_recommendation_id';

    protected function casts(): array
    {
        return [
            'status' => 'boolean',
            'type' => RecommendationType::class,
        ];
    }

    public static function fields(): array
    {
        return [
            Field::string('title')->localized()->rules('required', 'max:255'),
            Field::string('default_translation_key')->hidden()->readOnly(),
        ];
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('status', true);
    }

    /** @return BelongsTo<Context, $this> */
    public function context(): BelongsTo
    {
        return $this->belongsTo(Context::class, 'context_id');
    }

    /** @return HasMany<ReviewAssignment, $this> */
    public function reviewAssignments(): HasMany
    {
        return $this->hasMany(ReviewAssignment::class, 'reviewer_recommendation_id');
    }

    /** A reviewer has given it, so it can neither change nor go. */
    public function isInUse(): bool
    {
        return $this->reviewAssignments()->exists();
    }
}
