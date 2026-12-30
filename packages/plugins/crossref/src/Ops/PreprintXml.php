<?php

namespace Crossref\Ops;

use App\Enums\RelationStatus;
use Crossref\Xml\ContributorsXml;
use Crossref\Xml\FullText;
use Crossref\Xml\ReferencesXml;
use Crossref\Xml\WorkXml;
use Locale;
use Pkp\Core\Models\Publication;
use Pkp\Core\References\Identifiers;
use Pkp\Galleys\Galley;

/** The records of a preprint, which is "posted content" for Crossref. */
final readonly class PreprintXml extends WorkXml
{
    public const array RELATIONS = [...parent::RELATIONS, 'publications.galleys.submissionFile.file', 'publications.galleys.submissionFile.genre'];

    protected function record(Publication $preprint): void
    {
        $this->xml->group('posted_content', [
            'type' => 'preprint', 'language' => Locale::getPrimaryLanguage($this->submission->locale),
        ], function () use ($preprint) {
            new ContributorsXml($this->xml, $this->submission->locale)->ofWork($preprint->contributors);
            $this->titles($preprint, most: 1);

            if ($preprint->date_published !== null) {
                $this->elements->date('posted_date', $preprint->date_published);
            }

            $this->abstracts($preprint);
            $this->fundersAndLicence($preprint);
            $this->relations($preprint, $this->sameWork($preprint));
            $this->elements->doi($preprint->doi, $preprint->addressForDoi(), fn () => $this->fullTexts($preprint));
            new ReferencesXml($this->xml)->write($preprint->citations);
        });
    }

    /**
     * An earlier version is one of the current version. And there may be an article in a journal.
     *
     * @return list<array{string, string}>
     */
    private function sameWork(Publication $preprint): array
    {
        $current = $this->submission->publications->find($this->submission->current_publication_id)?->doi;
        $article = $preprint->relation_status === RelationStatus::Published && filled($preprint->vor_doi)
            ? app(Identifiers::class)->bare('doi', trim($preprint->vor_doi))
            : null;

        return array_values(array_filter([
            $current === null || $current->is($preprint->doi) ? null : ['isVersionOf', $current->doi],
            $article === null ? null : ['isPreprintOf', $article],
        ]));
    }

    private function fullTexts(Publication $preprint): void
    {
        $this->collections($preprint->getRelationValue('galleys')->toBase()
            ->filter(fn (Galley $galley) => $galley->isListed() && ! $galley->isSupplementary())
            ->map(fn (Galley $galley) => new FullText(
                str_replace('/preprint/view/', '/preprint/download/', $preprint->addressForDoi()).'/'.$galley->urlId(),
                (string) $galley->locale,
                $galley->isRemote() ? null : $galley->submissionFile?->file?->mimetype,
                $galley->isRemote(),
            )));
    }
}
