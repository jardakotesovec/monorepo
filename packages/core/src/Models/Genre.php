<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Pkp\Core\Enums\GenreCategory;
use Pkp\Core\Fields\Field;
use Pkp\Core\Installation\DefaultText;
use Pkp\Core\Models\Concerns\HasSettings;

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

    /** Does the application bring it, or did the context add it? */
    public function isDefault(): bool
    {
        return array_key_exists((string) $this->entry_key, DefaultText::data('genres'));
    }

    #[Scope]
    protected function enabled(Builder $query): void
    {
        $query->where('enabled', 1);
    }

    /** @return BelongsTo<Context, $this> */
    public function context(): BelongsTo
    {
        return $this->belongsTo(Context::class, 'context_id');
    }

    /** @return HasMany<SubmissionFile, $this> */
    public function submissionFiles(): HasMany
    {
        return $this->hasMany(SubmissionFile::class, 'genre_id');
    }
}
