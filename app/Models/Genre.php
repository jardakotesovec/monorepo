<?php

namespace App\Models;

use App\Enums\GenreCategory;
use App\Fields\Field;
use App\Installation\DefaultText;
use App\Models\Concerns\HasSettings;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * What a file is, e.g. "Article Text" or "Data Set". One of the application is
 * only disabled when somebody deletes it, so that it can come back.
 */
final class Genre extends Model
{
    use HasFactory, HasSettings;

    protected $primaryKey = 'genre_id';

    protected function casts(): array
    {
        return [
            'seq' => 'integer',
            'category' => GenreCategory::class,
            'enabled' => 'boolean',
            'dependent' => 'boolean',
            'supplementary' => 'boolean',
            'required' => 'boolean',
            'supports_file_variants' => 'boolean',
        ];
    }

    public static function fields(): array
    {
        return [
            Field::string('name')->localized()->rules('required', 'max:255'),
        ];
    }

    /** Does the application bring it, or did the journal add it? */
    public function isDefault(): bool
    {
        return array_key_exists((string) $this->entry_key, DefaultText::data('genres'));
    }

    #[Scope]
    protected function enabled(Builder $query): void
    {
        $query->where('enabled', 1);
    }

    /** @return BelongsTo<Journal, $this> */
    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class, 'context_id');
    }

    /** @return HasMany<SubmissionFile, $this> */
    public function submissionFiles(): HasMany
    {
        return $this->hasMany(SubmissionFile::class, 'genre_id');
    }
}
