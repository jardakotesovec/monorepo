<?php

namespace App\Models;

use App\Enums\CategoryOrder;
use App\Fields\Field;
use App\Models\Concerns\HasAutomaticEditors;
use App\Models\Concerns\HasSettings;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A subject area of a journal. Categories can be nested. */
final class Category extends Model
{
    use HasAutomaticEditors, HasFactory, HasSettings;

    protected $primaryKey = 'category_id';

    protected function casts(): array
    {
        return ['image' => 'array'];
    }

    public static function fields(): array
    {
        return [
            Field::string('title')->localized()->rules('required', 'max:255'),
            Field::html('description')->localized(),
            Field::enum('sort_option', CategoryOrder::class)->default(CategoryOrder::PublicationDateDesc)->description('Order of the articles on the page of the category.'),
        ];
    }

    /** @return BelongsTo<Journal, $this> */
    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class, 'context_id');
    }

    /** @return BelongsTo<self, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<self, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /** @return BelongsToMany<Publication, $this> */
    public function publications(): BelongsToMany
    {
        return $this->belongsToMany(Publication::class, 'publication_categories', 'category_id', 'publication_id');
    }

    /** Needs the journal. */
    public function url(): string
    {
        return url("{$this->journal->path}/catalog/category/$this->path");
    }
}
