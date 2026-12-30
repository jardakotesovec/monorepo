<?php

namespace NativeXml\Export;

use NativeXml\Format;
use NativeXml\Identity;
use Pkp\Core\Enums\ContributorRoleType;
use Pkp\Core\Enums\ContributorType;
use Pkp\Core\Models\Affiliation;
use Pkp\Core\Models\Citation;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\ContributorRole;
use Pkp\Core\Models\Publication;
use Pkp\Core\Support\Term;

/**
 * Writes what a version has in every application. The application opens and closes the element, and writes what readers get
 * between the two parts:
 *
 *     $xml->open('publication', [...$this->publications->attributes($publication), 'section_ref' => …]);
 *     $this->publications->writeMetadata($writer, $publication);
 *     …
 *     $this->publications->writeReferences($writer, $publication);
 */
final readonly class PublicationWriter
{
    public function __construct(private CoverWriter $covers, private Identity $identity) {}

    /** @return array<string, string|int|null> */
    public function attributes(Publication $publication): array
    {
        return [
            'version_stage' => $publication->version_stage?->value,
            'version_minor' => $publication->version_minor,
            'version_major' => $publication->version_major,
            'source_publication_id' => $publication->source_publication_id,
            'id' => $publication->id,
            'status' => $publication->status->value,
            'primary_contact_id' => $publication->primary_contact_id,
            'url_path' => $publication->url_path,
            'date_published' => $publication->date_published?->format('Y-m-d'),
        ];
    }

    /** From its identifiers to its contributors. */
    public function writeMetadata(Writer $writer, Publication $publication): void
    {
        $xml = $writer->xml;
        $writer->identifiers($publication->id, $publication->publisher_id, $publication->doi);
        $writer->furtherIdentifiers($publication);
        $writer->pluginFields($publication);

        $publication->title->isEmpty()
            ? $xml->required('title', '', ['locale' => $publication->submission->locale])
            : $xml->localized('title', $publication->title);

        foreach (Format::TEXTS as $attribute => $name) {
            $xml->localized($name, $publication->$attribute);
        }

        $xml->leaf('licenseUrl', $publication->license_url);
        $xml->localized('copyrightHolder', $publication->copyright_holder);
        $xml->leaf('copyrightYear', $publication->copyright_year);

        foreach (Format::TERMS as $attribute => [$list, $single]) {
            foreach ($publication->$attribute->all() as $locale => $terms) {
                $this->writeTerms($writer, $list, $single, $locale, $terms);
            }
        }

        if ($publication->contributors->isNotEmpty()) {
            $xml->open('authors');
            $publication->contributors->each(fn (Contributor $contributor) => $this->writeContributor($writer, $contributor, $publication));
            $xml->close();
        }
    }

    /** Its references, and what the context was called when it was published. */
    public function writeReferences(Writer $writer, Publication $publication): void
    {
        if ($publication->citations->isNotEmpty()) {
            $writer->xml->open('citations');
            $publication->citations->each(fn (Citation $citation) => $writer->xml->leaf('citation', $citation->raw_citation));
            $writer->xml->close();
        }

        $this->identity->write($writer->xml, $publication, 'contextName', 'contextAbbreviation', 'contextPrimaryLocale', 'publisherLocation');
    }

    /** Where they are among the other elements depends on the application. */
    public function writeCovers(Writer $writer, Publication $publication, string $place): void
    {
        $covers = array_filter($publication->cover_image->all(), fn (array $cover) => isset($cover['uploadName']));

        $this->covers->write($writer, $covers, 'plugins.importexport.common.error.publicationCoverImageMissing', $publication->id, $place);
    }

    /** @param list<Term> $terms */
    private function writeTerms(Writer $writer, string $list, string $single, string $locale, array $terms): void
    {
        if ($terms === []) {
            return;
        }

        $writer->xml->open($list, ['locale' => $locale]);

        foreach ($terms as $term) {
            $writer->xml->open($single)
                ->leaf('name', $term->name)
                ->leaf('identifier', $term->identifier)
                ->leaf('source', $term->source)
                ->close();
        }

        $writer->xml->close();
    }

    private function writeContributor(Writer $writer, Contributor $contributor, Publication $publication): void
    {
        $xml = $writer->xml;
        $xml->open('author', [
            'primary_contact' => $contributor->id === $publication->primary_contact_id ? 'true' : null,
            'include_in_browse' => $contributor->include_in_browse ? 'true' : 'false',
            'seq' => (int) $contributor->seq,
            'id' => $contributor->id,
            'contributor_type' => $contributor->contributor_type->value,
        ]);
        $writer->pluginFields($contributor);

        // The format has the name of an organisation where that of a person is.
        $names = match ($contributor->contributor_type) {
            ContributorType::Person => $contributor->given_name,
            ContributorType::Organization => $contributor->organization_name,
            ContributorType::Anonymous => null,
        };

        $names === null || $names->isEmpty()
            ? $xml->required('givenname', $names === null ? ContributorType::Anonymous->value : '', ['locale' => $publication->submission->locale])
            : $xml->localized('givenname', $names);

        if ($contributor->contributor_type === ContributorType::Person) {
            $xml->localized('familyname', $contributor->family_name);
        }

        $contributor->affiliations->each(fn (Affiliation $affiliation) => $this->writeAffiliation($writer, $affiliation, $publication));

        $xml->leaf('country', $contributor->country);
        $xml->leaf('email', $contributor->email);
        $xml->leaf('url', $contributor->url);
        $xml->leaf('orcid', $contributor->orcid);
        $xml->localized('biography', $contributor->biography);

        $xml->open('contributor_roles');
        // The format wants a role for everybody. An author is what somebody without one is taken for.
        ($contributor->roles->isEmpty() ? $writer->contributorRoles->where('contributor_role_identifier', ContributorRoleType::Author)->take(1) : $contributor->roles)
            ->each(fn (ContributorRole $role) => $xml->leaf('contributor_role_id', $role->id));
        $xml->close();

        $xml->close();
    }

    private function writeAffiliation(Writer $writer, Affiliation $affiliation, Publication $publication): void
    {
        if ($affiliation->ror === null) {
            if (! $affiliation->name->isEmpty()) {
                $writer->xml->open('affiliation');
                $writer->xml->localized('name', $affiliation->name);
                $writer->xml->close();
            }

            return;
        }

        $writer->xml->open('rorAffiliation')->leaf('ror', $affiliation->ror);

        foreach ($publication->languages() as $locale) {
            $writer->xml->leaf('name', $affiliation->displayName($locale), ['locale' => $locale]);
        }

        $writer->xml->close();
    }
}
