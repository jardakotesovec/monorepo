<?php

namespace Crossref\Xml;

use Illuminate\Support\Collection;
use Locale;
use Pkp\Core\Enums\ContributorRoleType;
use Pkp\Core\Enums\ContributorType;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Models\Affiliation;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\ContributorRole;
use Pkp\Core\Models\CreditRole;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\User;
use Pkp\Core\Support\Localized;
use Pkp\Core\Xml\XmlBuilder;

/** Who wrote a work or a review. */
final readonly class ContributorsXml
{
    /** @param string $locale the language of the work */
    public function __construct(private XmlBuilder $xml, private string $locale) {}

    /** @param Collection<int, Contributor> $contributors */
    public function ofWork(Collection $contributors): void
    {
        $contributors = $contributors->filter(fn (Contributor $contributor) => $contributor->name($this->locale) !== '')->values();

        if ($contributors->isEmpty()) {
            return;
        }

        $this->xml->group('contributors', [], function () use ($contributors) {
            foreach ($contributors as $position => $contributor) {
                $sequence = ['sequence' => $position === 0 ? 'first' : 'additional'];

                match ($contributor->contributor_type) {
                    ContributorType::Organization => $this->xml->leaf('organization', $contributor->name($this->locale), [
                        ...$sequence, 'contributor_role' => $this->mainRole($contributor),
                    ]),
                    ContributorType::Anonymous => $this->xml->group('anonymous', $sequence, fn () => $this->rolesAndAffiliations($contributor)),
                    ContributorType::Person => $this->person(
                        $sequence, $contributor->given_name, $contributor->family_name, $contributor->orcid, (bool) $contributor->is_orcid_verified,
                        fn () => $this->rolesAndAffiliations($contributor),
                    ),
                };
            }
        });
    }

    /** The reviewer is named only if the authors knew the name, too. */
    public function ofReview(ReviewAssignment $review): void
    {
        $attributes = ['contributor_role' => 'reviewer-external', 'sequence' => 'first'];
        $reviewer = $review->review_method === ReviewMethod::Open ? $review->reviewer : null;

        $this->xml->group('contributors', [], fn () => $reviewer === null
            ? $this->xml->group('anonymous', $attributes)
            : $this->person($attributes, $reviewer->given_name, $reviewer->family_name, $reviewer->orcid, (bool) $reviewer->is_orcid_verified,
                fn () => $this->affiliation($reviewer)));
    }

    /**
     * @param  array<string, string>  $attributes
     * @param  callable(): mixed  $more  what stands between the name and the ORCID iD
     */
    private function person(array $attributes, Localized $given, Localized $family, ?string $orcid, bool $isVerified, callable $more): void
    {
        $language = filled($given->in($this->locale)) ? $this->locale : $given->bestLocale($this->locale);
        [$givenName, $familyName] = [(string) $given->in((string) $language), (string) $family->in((string) $language)];
        $hasBoth = trim($givenName) !== '' && trim($familyName) !== '';
        $others = $hasBoth
            ? array_filter($family->all(), fn (?string $name, string $locale) => $locale !== $language && filled($name), ARRAY_FILTER_USE_BOTH)
            : [];

        $this->xml->group('person_name', [...$attributes, 'language' => $hasBoth ? Locale::getPrimaryLanguage($language) : null], function () use ($hasBoth, $givenName, $familyName, $more, $orcid, $isVerified, $others, $given) {
            if ($hasBoth) {
                $this->xml->leaf('given_name', $givenName);
            }

            // Who has one name only is found by it.
            $this->xml->leaf('surname', $hasBoth ? $familyName : $givenName.$familyName);
            $more();
            $this->xml->leaf('ORCID', $orcid, ['authenticated' => $isVerified ? 'true' : 'false']);

            if ($others !== []) {
                $this->xml->group('alt-name', [], function () use ($others, $given) {
                    foreach ($others as $locale => $name) {
                        $this->xml->group('name', ['language' => Locale::getPrimaryLanguage($locale)], fn () => $this->xml
                            ->leaf('surname', $name)
                            ->leaf('given_name', $given->in($locale)));
                    }
                });
            }
        });
    }

    private function rolesAndAffiliations(Contributor $contributor): void
    {
        $contributor->roles->unique('contributor_role_identifier')
            ->each(fn (ContributorRole $role) => $this->xml->group('role', ['type' => $this->nameOf($role->contributor_role_identifier), 'vocab' => 'crossref']));
        $contributor->creditRoles
            ->each(fn (CreditRole $role) => $this->xml->group('role', ['type' => basename($role->credit_role_identifier), 'vocab' => 'credit']));

        $affiliations = $contributor->affiliations->filter(fn (Affiliation $affiliation) => $affiliation->displayName($this->locale) !== '');

        if ($affiliations->isNotEmpty()) {
            $this->xml->group('affiliations', [], fn () => $affiliations->each(fn (Affiliation $affiliation) => $this->xml
                ->group('institution', [], fn () => $this->xml
                    ->leaf('institution_name', $affiliation->displayName($this->locale))
                    ->leaf('institution_id', $affiliation->ror, ['type' => 'ror']))));
        }
    }

    private function affiliation(User $reviewer): void
    {
        $name = $reviewer->affiliation->best($this->locale);

        if (filled($name)) {
            $this->xml->group('affiliations', [], fn () => $this->xml->group('institution', [], fn () => $this->xml->leaf('institution_name', $name)));
        }
    }

    /** Crossref takes one role of an organisation only. */
    private function mainRole(Contributor $organization): ?string
    {
        $roles = $organization->roles->pluck('contributor_role_identifier');
        $role = $roles->contains(ContributorRoleType::Author) ? ContributorRoleType::Author : $roles->first();

        return $role === null ? null : $this->nameOf($role);
    }

    private function nameOf(ContributorRoleType $role): string
    {
        return strtolower(str_replace('_', '-', $role->value));
    }
}
