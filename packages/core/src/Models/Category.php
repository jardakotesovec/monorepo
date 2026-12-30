<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Concerns\HasAutomaticEditors;
use Pkp\Core\Models\Concerns\HasSettings;

/** A subject area of a context. Categories can be nested. The order of the works on its page, `sort_option`, is a field of each application. */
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
        ];
    }

    /** @return BelongsTo<Context, $this> */
    public function context(): BelongsTo
    {
        return $this->belongsTo(Context::class, 'context_id');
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

    /** Each application has the page of a category at an address of its own. Needs the context. */
    public function url(): string
    {
        return route('catalog.category', [$this->context, $this->path]);
    }
}
