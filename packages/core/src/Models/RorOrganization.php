<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Locale;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Concerns\HasSettings;
use Pkp\Core\Support\SearchPhrase;

/** The local copy of an entry of the Research Organization Registry, https://ror.org. */
final class RorOrganization extends Model
{
    use HasFactory, HasSettings;

    protected $table = 'rors';

    protected $primaryKey = 'ror_id';

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public static function fields(): array
    {
        return [
            // The registry uses languages such as "fr", not the locales of a context, and "no_lang_code".
            Field::string('name')->localized()->rules('required'),
        ];
    }

    /** Still exists according to the registry. */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', 1);
    }

    /** Every word is found in the name, in any language, or in the ROR id. */
    #[Scope]
    protected function search(Builder $query, string $phrase): void
    {
        foreach (SearchPhrase::words($phrase) as $word) {
            $query->whereLike('search_phrase', SearchPhrase::containing($word));
        }
    }

    /** @return HasMany<Affiliation, $this> */
    public function affiliations(): HasMany
    {
        return $this->hasMany(Affiliation::class, 'ror', 'ror');
    }

    /** @return HasMany<Funder, $this> */
    public function funders(): HasMany
    {
        return $this->hasMany(Funder::class, 'ror', 'ror');
    }

    /** The name in the language of the locale, otherwise the one the organisation prefers. */
    public function displayName(?string $locale = null): string
    {
        $language = Locale::getPrimaryLanguage($locale ?? app()->getLocale());

        // The registry does not tell the two written forms of Norwegian apart.
        $language = in_array($language, ['nb', 'nn'], true) && ! isset($this->name[$language]) ? 'no' : $language;

        return $this->name->in($language) ?? $this->name->in($this->display_locale) ?? $this->name->best() ?? $this->ror;
    }
}
