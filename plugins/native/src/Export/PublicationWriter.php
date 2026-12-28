<?php

namespace NativeXml\Export;

use App\Enums\ContributorRoleType;
use App\Enums\ContributorType;
use App\Models\Affiliation;
use App\Models\Citation;
use App\Models\Contributor;
use App\Models\ContributorRole;
use App\Models\Galley;
use App\Models\Issue;
use App\Models\Publication;
use App\Models\Section;
use App\Support\Term;
use Illuminate\Container\Attributes\Storage;
use Illuminate\Contracts\Filesystem\Filesystem;
use NativeXml\Format;

/** Writes a version: metadata, contributors, galleys and references. */
final readonly class PublicationWriter
{
    public function __construct(#[Storage('public')] private Filesystem $publicFiles) {}

    /**
     * @param  list<int>  $files  ids of the submission files that were written
     * @param  Issue|null  $around  the issue in which it is written, if any
     */
    public function write(Writer $writer, Publication $publication, array $files, ?Issue $around, string $place): void
    {
        $xml = $writer->xml;
        $xml->open('publication', [
            'version_stage' => $publication->version_stage?->value,
            'version_minor' => $publication->version_minor,
            'version_major' => $publication->version_major,
            'source_publication_id' => $publication->source_publication_id,
            'id' => $publication->id,
            'status' => $publication->status->value,
            'primary_contact_id' => $publication->primary_contact_id,
            'url_path' => $publication->url_path,
            'seq' => $publication->isPublished() ? (int) $publication->seq : 0,
            'access_status' => $publication->access_status->value ?? 0,
            'date_published' => $publication->date_published?->format('Y-m-d'),
            'section_ref' => $publication->section === null ? '' : self::nameOf($publication->section, $publication->submission->journal->primary_locale),
        ]);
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

        $publication->galleys->each(fn (Galley $galley) => $this->writeGalley($writer, $galley, $files, $publication->submission->locale));

        if ($publication->citations->isNotEmpty()) {
            $xml->open('citations');
            $publication->citations->each(fn (Citation $citation) => $xml->leaf('citation', $citation->raw_citation));
            $xml->close();
        }

        $xml->localized('contextName', $publication->journal_name);
        $xml->localized('contextAbbreviation', $publication->journal_abbreviation);
        $xml->leaf('contextPrimaryLocale', $publication->journal_primary_locale);
        $xml->leaf('publisherLocation', $publication->publisher_location);

        // Inside an issue a version is in that issue unless it says otherwise.
        if ($publication->issue_id !== $around?->id) {
            $writer->issueIdentification($publication->issue);
        }

        $xml->leaf('pages', $publication->pages);
        $writer->covers(
            array_filter($publication->cover_image->all(), fn (array $cover) => isset($cover['uploadName'])),
            $this->publicFiles, "journals/{$publication->submission->context_id}", 'plugins.importexport.common.error.publicationCoverImageMissing', $publication->id, $place,
        );
        $xml->leaf('onlineIssn', $publication->online_issn);
        $xml->leaf('printIssn', $publication->print_issn);
        $xml->leaf('publisher', $publication->publisher);
        $xml->close();
    }

    /** What a section is called in the files. The language must not depend on who writes the file. */
    public static function nameOf(Section $section, string $primaryLocale): string
    {
        return (string) ($section->abbreviation->in($primaryLocale) ?? $section->abbreviation->best($primaryLocale)
            ?? $section->title->in($primaryLocale) ?? $section->title->best($primaryLocale));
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

    /** @param list<int> $files */
    private function writeGalley(Writer $writer, Galley $galley, array $files, string $locale): void
    {
        $xml = $writer->xml;
        $xml->open('article_galley', [
            'locale' => $galley->locale,
            'url_path' => $galley->url_path,
            'approved' => $galley->is_approved ? 'true' : 'false',
        ]);
        $writer->identifiers($galley->id, $galley->publisher_id, $galley->doi);
        $writer->furtherIdentifiers($galley);
        $writer->pluginFields($galley);
        $xml->required('name', (string) $galley->label, ['locale' => $galley->locale ?? $locale]);
        $xml->leaf('seq', (int) $galley->seq);

        if ($galley->isRemote()) {
            $xml->open('remote', ['src' => $galley->remote_url])->close();
        } elseif (in_array($galley->submission_file_id, $files, true)) {
            $xml->open('submission_file_ref', ['id' => $galley->submission_file_id])->close();
        }

        $xml->close();
    }
}
