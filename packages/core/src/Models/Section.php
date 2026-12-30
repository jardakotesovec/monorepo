<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Concerns\HasAutomaticEditors;
use Pkp\Core\Models\Concerns\HasSettings;
use Pkp\Core\Support\Localized;

/**
 * What submissions are made to and editors are responsible for: a section of a journal, a series of a press. Its table
 * is said in the ApplicationDefinition. These columns are in each:
 *
 * @property int|null $review_form_id
 * @property float $seq
 * @property bool $editor_restricted
 * @property bool $is_inactive
 */
final class Section extends Model
{
    use HasAutomaticEditors, HasFactory, HasSettings;

    public function __construct(array $attributes = [])
    {
        $this->table = ApplicationDefinition::current()->section()->table;
        $this->primaryKey = ApplicationDefinition::current()->section()->key;

        parent::__construct($attributes);
    }

    /** What points to it is named like this too. */
    public static function keyName(): string
    {
        return ApplicationDefinition::current()->section()->key;
    }

    /** Whether every submission belongs to one. */
    public static function isRequired(): bool
    {
        return ApplicationDefinition::current()->section()->isRequired;
    }

    protected function casts(): array
    {
        return [
            'seq' => 'float',
            'editor_restricted' => 'boolean',
            'is_inactive' => 'boolean',
        ];
    }

    public static function fields(): array
    {
        return [
            Field::string('title')->localized()->rules('required', 'max:255'),
            Field::string('identify_type')->localized()->description('What an article of the section is called, e.g. "Review Article".'),
            Field::html('policy')->localized(),
        ];
    }

    /** The title as lists show it. An application can give it a prefix, e.g. "The Green Books" for a series. */
    public function name(): Localized
    {
        $prefix = self::field('prefix') === null ? null : $this->getAttribute('prefix');

        return $prefix === null ? $this->title : new Localized(Arr::map($this->title->all(), fn (string $title, string $locale) => trim($prefix->in($locale).' '.$title)));
    }

    /** Open for new submissions. */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_inactive', 0);
    }

    /** @return BelongsTo<Context, $this> */
    public function context(): BelongsTo
    {
        return $this->belongsTo(Context::class, ApplicationDefinition::current()->section()->contextKey);
    }

    /** @return BelongsTo<ReviewForm, $this> */
    public function reviewForm(): BelongsTo
    {
        return $this->belongsTo(ReviewForm::class, 'review_form_id');
    }

    /** @return HasMany<Publication, $this> */
    public function publications(): HasMany
    {
        return $this->hasMany(Publication::class, $this->primaryKey);
    }

    /** Where the application asks for abstracts, see SectionTable. */
    public function needsAbstract(): bool
    {
        return ! ($this->attributes['abstracts_not_required'] ?? false);
    }

    /** Null if an abstract can have any length. */
    public function abstractLimit(): ?int
    {
        return max(0, (int) ($this->attributes['abstract_word_count'] ?? 0)) ?: null;
    }

    /** What an article of the section is called where it stands alone, e.g. "Review Article". */
    public function label(): string
    {
        return (string) ($this->identify_type->best() ?? $this->title);
    }
}
