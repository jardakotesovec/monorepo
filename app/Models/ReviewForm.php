<?php

namespace App\Models;

use App\Fields\Field;
use App\Models\Concerns\HasSettings;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A questionnaire for reviewers. */
final class ReviewForm extends Model
{
    use HasFactory, HasSettings;

    protected $primaryKey = 'review_form_id';

    /** The type of journals. Nothing else has review forms. */
    protected $attributes = ['assoc_type' => 0x100];

    protected function casts(): array
    {
        return [
            'seq' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public static function fields(): array
    {
        return [
            Field::string('title')->localized()->rules('required', 'max:255'),
            Field::html('description')->localized(),
        ];
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', 1);
    }

    /** @return BelongsTo<Journal, $this> */
    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class, 'assoc_id');
    }

    /** @return HasMany<ReviewFormElement, $this> */
    public function elements(): HasMany
    {
        return $this->hasMany(ReviewFormElement::class, 'review_form_id')->orderBy('seq')->orderBy('review_form_element_id');
    }

    /** @return HasMany<ReviewAssignment, $this> */
    public function reviewAssignments(): HasMany
    {
        return $this->hasMany(ReviewAssignment::class, 'review_form_id');
    }

    /** A reviewer answers it or has answered it, so its questions must stay as they are. */
    public function isInUse(): bool
    {
        return $this->reviewAssignments()->where('declined', 0)->exists();
    }
}
