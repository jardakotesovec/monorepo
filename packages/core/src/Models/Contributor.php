<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Pkp\Core\Enums\ContributorType;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Concerns\AppendsToList;
use Pkp\Core\Models\Concerns\HasOrcid;
use Pkp\Core\Models\Concerns\HasPersonName;
use Pkp\Core\Models\Concerns\HasSettings;
use Pkp\Core\Rules\CountryCode;
use Pkp\Core\Rules\RorId;

/**
 * A person or organisation that is named on one version of a submission. It is
 * a copy of its own: later changes of a user account do not reach it.
 */
final class Contributor extends Model
{
    use AppendsToList, HasFactory, HasOrcid, HasPersonName, HasSettings;

    protected $table = 'authors';

    protected $primaryKey = 'author_id';

    protected $attributes = [
        'contributor_type' => ContributorType::Person->value,
        'include_in_browse' => true,
    ];

    protected function casts(): array
    {
        return [
            'contributor_type' => ContributorType::class,
            'include_in_browse' => 'boolean',
            'seq' => 'float',
        ];
    }

    public static function fields(): array
    {
        return [
            Field::string('given_name')->localized(),
            Field::string('family_name')->localized(),
            Field::string('preferred_public_name')->localized()
                ->description('How the name is shown to readers, if it differs from given and family name.'),
            Field::string('organization_name')->localized(),
            Field::string('ror')->storedAs('rorId')->rules(new RorId)->webAddress()->description('The organisation itself, if the contributor is one. Where a person works is an affiliation.'),
            Field::html('biography')->localized(),
            Field::html('competing_interests')->localized(),
            Field::string('country')->rules(new CountryCode),
            Field::string('url')->webAddress(),

            ...self::orcidFields(),
            Field::boolean('orcid_verification_requested')->readOnly(),
            Field::string('orcid_work_put_code')->hidden()->description('The number of the article on the ORCID record, see DepositOrcidWork.'),
        ];
    }

    /** @return BelongsTo<Publication, $this> */
    public function publication(): BelongsTo
    {
        return $this->belongsTo(Publication::class, 'publication_id');
    }

    /** @return HasMany<Affiliation, $this> */
    public function affiliations(): HasMany
    {
        return $this->hasMany(Affiliation::class, 'author_id')->orderBy('author_affiliation_id');
    }

    /**
     * Both kinds of roles are in one table, so each relation has to leave the
     * rows of the other one alone when it is synced.
     *
     * @return BelongsToMany<ContributorRole, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(ContributorRole::class, 'credit_contributor_roles', 'contributor_id', 'contributor_role_id')
            ->wherePivotNotNull('contributor_role_id')
            ->orderBy('contributor_roles.contributor_role_id');
    }

    /**
     * With the degree in `$creditRole->credit->credit_degree`.
     *
     * @return BelongsToMany<CreditRole, $this, ContributorCredit, 'credit'>
     */
    public function creditRoles(): BelongsToMany
    {
        return $this->belongsToMany(CreditRole::class, 'credit_contributor_roles', 'contributor_id', 'credit_role_id')
            ->using(ContributorCredit::class)
            ->as('credit')
            ->withPivot('credit_degree')
            ->wherePivotNotNull('credit_role_id')
            ->orderBy('credit_roles.credit_role_id');
    }

    /**
     * What the authors have answered to the reviews in this person's name.
     *
     * @return BelongsToMany<ReviewRoundAuthorResponse, $this>
     */
    public function authorResponses(): BelongsToMany
    {
        return $this->belongsToMany(ReviewRoundAuthorResponse::class, 'review_round_author_response_authors', 'author_id', 'response_id');
    }

    protected function listKey(): string
    {
        return 'publication_id';
    }

    /**
     * The languages in which something is said about it. The context may have stopped using one of them since.
     *
     * @return list<string>
     */
    public function languages(): array
    {
        return array_values(array_unique([
            ...$this->languagesOf(['given_name', 'family_name', 'preferred_public_name', 'organization_name', 'biography', 'competing_interests']),
            ...$this->affiliations->flatMap(fn (Affiliation $affiliation) => $affiliation->languagesOf(['name'])),
        ]));
    }

    /** The name for readers. */
    public function name(?string $locale = null): string
    {
        return match ($this->contributor_type) {
            ContributorType::Person => $this->preferred_public_name->in($locale ?? app()->getLocale()) ?: $this->givenAndFamilyName($locale) ?? '',
            ContributorType::Organization => $this->organization_name->best($locale) ?? '',
            ContributorType::Anonymous => __('submission.submit.contributorType.anonymous', locale: $locale),
        };
    }
}
