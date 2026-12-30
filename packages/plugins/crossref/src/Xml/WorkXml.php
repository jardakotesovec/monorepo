<?php

namespace Crossref\Xml;

use Illuminate\Support\Collection;
use Pkp\Core\Dois\DoiInventory;
use Pkp\Core\Dois\DoiSettings;
use Pkp\Core\Enums\DataIdentifierType;
use Pkp\Core\Enums\DataRelationship;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Models\DataCitation;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Funder;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Xml\Markup;
use Pkp\Core\Xml\XmlBuilder;

/** The records of a work: one for each DOI of its versions, made from the newest version that has it. The application puts the parts in order. */
abstract readonly class WorkXml
{
    /** What it reads, besides the relations of the DoiInventory. */
    public const array RELATIONS = [
        'context', 'funders', 'publications.contributors.affiliations', 'publications.contributors.roles',
        'publications.contributors.creditRoles', 'publications.citations', 'publications.dataCitations',
    ];

    protected Elements $elements;

    public function __construct(protected Submission $submission, protected XmlBuilder $xml)
    {
        $this->elements = new Elements($xml);
    }

    abstract protected function record(Publication $version): void;

    /** @param Collection<int, Doi> $only these of its DOIs */
    public function write(Collection $only): void
    {
        foreach ($this->versions() as $version) {
            if ($only->contains('doi_id', $version->doi_id)) {
                $this->record($version);
            }
        }
    }

    /** @return list<Publication> with DOIs of their own, the newest first */
    protected function versions(): array
    {
        return new DoiInventory(new DoiSettings($this->submission->context))->publishedVersions($this->submission);
    }

    /**
     * That of the submission first, then those in other languages.
     *
     * @param  int  $most  how many Crossref takes
     */
    protected function titles(Publication $version, int $most): void
    {
        $languages = array_keys(array_filter($version->title->all(), filled(...)));
        usort($languages, fn (string $a, string $b) => ($b === $this->submission->locale) <=> ($a === $this->submission->locale));

        foreach (array_slice($languages, 0, $most) as $language) {
            $this->xml->group('titles', [], function () use ($version, $language) {
                Markup::of(e((string) $version->prefix->in($language)).' '.$version->title->in($language))->writeInline($this->xml, 'title');
                Markup::of((string) $version->subtitle->in($language))->writeInline($this->xml, 'subtitle');
            });
        }
    }

    protected function abstracts(Publication $version): void
    {
        foreach ($version->abstract->all() as $language => $abstract) {
            $abstract = Markup::of((string) $abstract);

            if (! $abstract->isEmpty()) {
                $this->xml->group('jats:abstract', ['xml:lang' => Languages::toBcp47($language)], fn () => $abstract->writeJats($this->xml));
            }
        }
    }

    protected function fundersAndLicence(Publication $version): void
    {
        $funders = $this->submission->funders->filter(fn (Funder $funder) => filled($funder->displayName($this->submission->locale)) || $funder->grants !== []);

        if ($funders->isNotEmpty()) {
            $this->xml->group('fr:program', ['name' => 'fundref'], fn () => $funders->each($this->funder(...)));
        }

        if (filled($version->license_url)) {
            $this->xml->group('ai:program', ['name' => 'AccessIndicators'], fn () => $this->xml->leaf('ai:license_ref', $version->license_url));
        }
    }

    /**
     * To the same work elsewhere and to data.
     *
     * @param  list<array{string, string}>  $sameWork  kinds of relations, such as "isVersionOf", each with a DOI
     */
    protected function relations(Publication $version, array $sameWork): void
    {
        $data = $version->dataCitations->filter(fn (DataCitation $citation) => filled($citation->identifier) || filled($citation->url));

        if ($sameWork === [] && $data->isEmpty()) {
            return;
        }

        $this->xml->group('rel:program', [], function () use ($sameWork, $data) {
            foreach ($sameWork as [$kind, $doi]) {
                $this->xml->group('rel:related_item', [], fn () => $this->xml
                    ->leaf('rel:intra_work_relation', $doi, ['relationship-type' => $kind, 'identifier-type' => 'doi']));
            }

            foreach ($data as $citation) {
                $isIdentified = filled($citation->identifier) && $citation->identifier_type !== null;
                $this->xml->group('rel:related_item', [], fn () => $this->xml
                    ->leaf('rel:description', $citation->title)
                    ->leaf('rel:inter_work_relation', $isIdentified ? $citation->identifier : $citation->url ?? $citation->identifier, [
                        // As JATS4R recommends, https://jats4r.niso.org/data-citations
                        'relationship-type' => $citation->relationship_type === DataRelationship::Generated ? 'isSupplementedBy' : 'references',
                        'identifier-type' => strtolower(($isIdentified ? $citation->identifier_type : DataIdentifierType::Uri)->value),
                    ]));
            }
        });
    }

    /**
     * Where Similarity Check and text mining find the work.
     *
     * @param  Collection<int, FullText>  $fullTexts
     */
    protected function collections(Collection $fullTexts): void
    {
        [$remote, $files] = $fullTexts->partition('isRemote');
        $pdfs = $files->where('type', 'application/pdf');
        $pdf = $pdfs->firstWhere('locale', $this->submission->locale) ?? $pdfs->first();
        $forCheck = $pdf === null ? $files : collect([$pdf]);

        if ($forCheck->isEmpty()) {
            $this->xml->group('collection', ['property' => 'crawler-based']);
        }

        foreach ($forCheck as $file) {
            $this->xml->group('collection', ['property' => 'crawler-based'], fn () => $this->xml
                ->group('item', ['crawler' => 'iParadigms'], fn () => $this->xml->leaf('resource', $file->address)));
        }

        $texts = $files->reject(fn (FullText $file) => preg_match('~^(?:audio|video)/~', (string) $file->type) === 1);

        if ($texts->isNotEmpty()) {
            $this->xml->group('collection', ['property' => 'text-mining'], fn () => $texts->concat($remote)->each(
                fn (FullText $file) => $this->xml->group('item', [], fn () => $this->xml->leaf('resource', $file->address, ['mime_type' => $file->type])),
            ));
        }
    }

    private function funder(Funder $funder): void
    {
        $assertion = fn (string $name, string $text, ?string $inside = null, ?string $insideName = null) => $this->xml->mixed(
            'fr:assertion',
            ['name' => $name],
            function () use ($text, $inside, $insideName) {
                $this->xml->text($text);

                if (filled($inside)) {
                    $this->xml->group('fr:assertion', ['name' => $insideName], fn () => $this->xml->text($inside));
                }
            },
        );

        $this->xml->group('fr:assertion', ['name' => 'fundgroup'], function () use ($funder, $assertion) {
            $name = $funder->displayName($this->submission->locale);

            if ($name !== '') {
                $assertion('funder_name', $name, $funder->ror, 'ror');
            }

            foreach ($funder->grants as $grant) {
                $number = $grant['grantNumber'] ?? null;

                if (filled($grant['grantDoi'] ?? null)) {
                    $assertion('grant_doi', $grant['grantDoi'], $number, 'award_number');
                } elseif (filled($number)) {
                    $assertion('award_number', $number);
                }
            }
        });
    }
}
