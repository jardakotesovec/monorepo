<?php

namespace App\Onix\Parts;

use App\Onix\CodeList;
use App\Onix\Product;
use Pkp\Core\Enums\ContributorRoleType;
use Pkp\Core\Enums\ContributorType;
use Pkp\Core\Models\Affiliation;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\ContributorRole;

/** Who made the book, a part of DescriptiveDetail. */
final readonly class Contributors
{
    private const string ORCID = '21';

    /** Of list 19 */
    private const string UNKNOWN = '01';

    private const string ANONYMOUS = '02';

    /** @return array<string, mixed> */
    public function of(Product $product): array
    {
        $contributors = $product->publication->contributors;

        return $contributors->isEmpty() ? ['NoContributor' => true] : ['Contributor' => $contributors->values()->map(
            fn (Contributor $contributor, int $position) => $this->describe($contributor, $position + 1, $product),
        )->all()];
    }

    private function describe(Contributor $contributor, int $number, Product $product): array
    {
        return [
            'SequenceNumber' => $number,
            'ContributorRole' => $contributor->roles->map($this->role(...))->unique()->values()->all() ?: ['Z99'],
            'NameIdentifier' => $contributor->is_orcid_verified && filled($contributor->orcid) ? ['NameIDType' => self::ORCID, 'IDValue' => $contributor->orcid] : null,
            ...$this->name($contributor, $product),
            'ProfessionalAffiliation' => $contributor->affiliations
                ->map(fn (Affiliation $affiliation) => ['Affiliation' => $affiliation->displayName($product->locale)])->all(),
            'BiographicalNote' => $product->text($contributor->biography),
            'ContributorPlace' => $this->place($product->code('CountryCode', CodeList::Countries, $contributor->country)),
        ];
    }

    private function role(ContributorRole $role): string
    {
        return match ($role->contributor_role_identifier) {
            ContributorRoleType::Author => 'A01',
            ContributorRoleType::Editor => 'B01',
            ContributorRoleType::Translator => 'B06',
            // "Other"
            default => 'Z99',
        };
    }

    private function name(Contributor $contributor, Product $product): array
    {
        // Both names from the same language.
        $locale = $contributor->given_name->bestLocale($product->locale) ?? '';
        $given = $contributor->given_name->in($locale) ?? '';
        $family = $contributor->family_name->in($locale) ?? '';

        return match (true) {
            $contributor->contributor_type === ContributorType::Anonymous => ['UnnamedPersons' => self::ANONYMOUS],
            blank($contributor->name($product->locale)) => ['UnnamedPersons' => self::UNKNOWN],
            $contributor->contributor_type === ContributorType::Organization => ['CorporateName' => $contributor->name($product->locale)],
            default => [
                'PersonName' => trim("$given $family"),
                'PersonNameInverted' => $family === '' ? $given : "$family, $given",
                'NamesBeforeKey' => $given,
                'KeyNames' => $family === '' ? $given : $family,
            ],
        };
    }

    private function place(?string $country): array
    {
        return $country === null ? [] : ['ContributorPlaceRelator' => '04', 'CountryCode' => $country];
    }
}
