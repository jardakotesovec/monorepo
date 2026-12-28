<?php

namespace App\Models;

use App\Fields\Field;
use App\Models\Concerns\HasAutomaticEditors;
use App\Models\Concerns\HasSettings;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A part of a journal with its own rules for submissions, e.g. "Reviews". */
final class Section extends Model
{
    use HasAutomaticEditors, HasFactory, HasSettings;

    protected $primaryKey = 'section_id';

    protected function casts(): array
    {
        return [
            'seq' => 'float',
            'editor_restricted' => 'boolean',
            'meta_indexed' => 'boolean',
            'meta_reviewed' => 'boolean',
            'abstracts_not_required' => 'boolean',
            'hide_title' => 'boolean',
            'hide_author' => 'boolean',
            'is_inactive' => 'boolean',
            'abstract_word_count' => 'integer',
        ];
    }

    public static function fields(): array
    {
        return [
            Field::string('title')->localized()->rules('required', 'max:255'),
            Field::string('abbreviation')->storedAs('abbrev')->localized()->rules('required', 'max:80'),
            Field::string('identify_type')->localized()->description('What an article of the section is called, e.g. "Review Article".'),
            Field::html('policy')->localized(),
        ];
    }

    /** Open for new submissions. */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_inactive', 0);
    }

    /** @return BelongsTo<Journal, $this> */
    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class, 'journal_id');
    }

    /** @return BelongsTo<ReviewForm, $this> */
    public function reviewForm(): BelongsTo
    {
        return $this->belongsTo(ReviewForm::class, 'review_form_id');
    }

    /** @return HasMany<Publication, $this> */
    public function publications(): HasMany
    {
        return $this->hasMany(Publication::class, 'section_id');
    }

    /** What an article of the section is called where it stands alone, e.g. "Review Article". */
    public function label(): string
    {
        return (string) ($this->identify_type->best() ?? $this->title);
    }
}
