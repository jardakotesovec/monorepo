<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Locale;
use Pkp\Core\Installation\DefaultText;

/**
 * A role of the Contributor Role Taxonomy, https://credit.niso.org. The same for all contexts.
 *
 * @property-read ContributorCredit $credit in the roles of a contributor
 */
final class CreditRole extends Model
{
    use HasFactory;

    protected $primaryKey = 'credit_role_id';

    /** @return BelongsToMany<Contributor, $this, ContributorCredit, 'credit'> */
    public function contributors(): BelongsToMany
    {
        return $this->belongsToMany(Contributor::class, 'credit_contributor_roles', 'credit_role_id', 'contributor_id')
            ->using(ContributorCredit::class)
            ->as('credit')
            ->withPivot('credit_degree');
    }

    /** In the language of the locale, or in English. */
    public function name(?string $locale = null): string
    {
        $names = DefaultText::data('credit_roles');
        $locale ??= app()->getLocale();
        $role = basename($this->credit_role_identifier);
        // Which script a language is written in is a part of some locales, a country of others.
        $script = str_ends_with($locale, '@latin') ? Locale::getPrimaryLanguage($locale).'_Latn' : $locale;

        return $names[$script][$role] ?? $names[Locale::getPrimaryLanguage($locale)][$role] ?? $names['en'][$role] ?? $this->credit_role_identifier;
    }
}
