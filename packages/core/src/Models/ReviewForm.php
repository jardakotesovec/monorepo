<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Concerns\HasSettings;

/** A questionnaire for reviewers. */
final class ReviewForm extends Model
{
    use HasFactory, HasSettings;

    protected $primaryKey = 'review_form_id';

    public function __construct(array $attributes = [])
    {
        // The type of contexts. Nothing else has review forms.
        $this->attributes = ['assoc_type' => ApplicationDefinition::current()->context()->assocType];

        parent::__construct($attributes);
    }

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

    /** @return BelongsTo<Context, $this> */
    public function context(): BelongsTo
    {
        return $this->belongsTo(Context::class, 'assoc_id');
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
