<?php

namespace Doaj;

use App\Dois\DoiAddress;
use App\Journal\PublishedJournal;
use App\Localization\Languages;
use App\Models\Affiliation;
use App\Models\Contributor;
use App\Models\Publication;
use App\Oai\ArticleMetadata;
use App\Xml\XmlBuilder;

/**
 * An article as DOAJ wants to have it, for its API and for the file that people upload.
 * https://doaj.org/api/v4/docs and https://doaj.org/docs/xml/
 */
final readonly class Record
{
    private ArticleMetadata $metadata;

    private PublishedJournal $journal;

    private string $locale;

    /** @param Publication $article with Articles::RECORD */
    public function __construct(private Publication $article)
    {
        $this->metadata = new ArticleMetadata($article);
        $this->journal = PublishedJournal::of($article, $article->submission->journal);
        $this->locale = $article->submission->locale;
    }

    public function doi(): ?string
    {
        return $this->article->doi?->doi;
    }

    public function url(): string
    {
        return new DoiAddress($this->article->submission->journal)->ofArticle($this->article);
    }

    /** @return list<string> why DOAJ will not take it */
    public function problems(): array
    {
        return array_values(array_filter([
            $this->metadata->titles() === [] ? __('plugins.importexport.doaj.error.noTitle') : null,
            $this->journal->issn() === null ? __('plugins.importexport.doaj.error.noIssn') : null,
        ]));
    }

    /** @return array<string, mixed> the body of a request */
    public function toArray(): array
    {
        $identifiers = array_filter(['doi' => $this->doi(), 'pissn' => $this->journal->printIssn, 'eissn' => $this->journal->onlineIssn]);
        $published = $this->article->date_published ?? $this->article->issue?->date_published;
        $titles = $this->metadata->titles();
        $keywords = array_values(array_unique($this->metadata->terms('keywords')[$this->locale] ?? []));

        return ['bibjson' => array_filter([
            'title' => $titles[$this->locale] ?? array_first($titles),
            'identifier' => array_map(fn (string $type, string $id) => ['type' => $type, 'id' => $id], array_keys($identifiers), array_values($identifiers)),
            'journal' => array_filter([
                'publisher' => $this->journal->publisher,
                'title' => $this->journal->name(),
                'issns' => array_values(array_filter([$this->journal->printIssn, $this->journal->onlineIssn])),
                'volume' => ((string) $this->article->issue?->shownVolume()) ?: null,
                'number' => $this->article->issue?->shownNumber(),
                'start_page' => $this->article->pageRange()[0] ?? null,
                'end_page' => $this->article->pageRange()[1] ?? null,
            ]),
            'year' => $published?->format('Y'),
            'month' => $published?->format('F'),
            'link' => [['url' => $this->url(), 'type' => 'fulltext', 'content_type' => 'html']],
            'author' => $this->article->contributors->map(fn (Contributor $author) => array_filter([
                'name' => $author->name($this->locale),
                'affiliation' => implode('; ', $this->affiliations($author)),
                'orcid_id' => $this->orcid($author),
            ]))->values()->all(),
            'abstract' => $this->metadata->abstracts()[$this->locale] ?? null,
            'keywords' => $keywords,
        ])];
    }

    /** Adds the element of the article to a file. */
    public function write(XmlBuilder $xml): void
    {
        $xml->group('record', [], function () use ($xml) {
            $institutions = $this->article->contributors->flatMap($this->affiliations(...))->unique()->values();

            $xml->leaf('language', $this->language($this->locale))
                ->leaf('publisher', $this->journal->publisher)
                ->leaf('journalTitle', $this->journal->name())
                ->leaf('issn', $this->journal->printIssn)
                ->leaf('eissn', $this->journal->onlineIssn)
                ->leaf('publicationDate', ($this->article->date_published ?? $this->article->issue?->date_published)?->format('Y-m-d'))
                ->leaf('volume', $this->article->issue?->shownVolume() ?: null)
                ->leaf('issue', $this->article->issue?->shownNumber())
                ->leaf('startPage', $this->article->pageRange()[0] ?? null)
                ->leaf('endPage', $this->article->pageRange()[1] ?? null)
                ->leaf('doi', $this->doi())
                ->leaf('publisherRecordId', $this->article->id)
                ->leaf('documentType', $this->article->type->in($this->locale));

            foreach ($this->ownLanguageFirst($this->metadata->titles()) as $locale => $title) {
                $xml->leaf('title', $title, ['language' => $this->language($locale)]);
            }

            if ($this->article->contributors->isNotEmpty()) {
                $xml->group('authors', [], fn () => $this->article->contributors->each(fn (Contributor $author) => $xml->group('author', [], function () use ($xml, $author, $institutions) {
                    $xml->leaf('name', $author->name($this->locale));

                    foreach ($this->affiliations($author) as $affiliation) {
                        $xml->leaf('affiliationId', $institutions->search($affiliation));
                    }

                    $xml->leaf('orcid_id', $this->orcid($author));
                })));
            }

            if ($institutions->isNotEmpty()) {
                $xml->group('affiliationsList', [], fn () => $institutions->each(fn (string $name, int $id) => $xml->leaf('affiliationName', $name, ['affiliationId' => $id])));
            }

            foreach ($this->ownLanguageFirst($this->metadata->abstracts()) as $locale => $abstract) {
                $xml->leaf('abstract', $abstract, ['language' => $this->language($locale)]);
            }

            $xml->leaf('fullTextUrl', $this->url(), ['format' => 'html']);

            foreach ($this->ownLanguageFirst($this->metadata->terms('keywords')) as $locale => $keywords) {
                $xml->group('keywords', ['language' => $this->language($locale)], fn () => array_map(fn (string $keyword) => $xml->leaf('keyword', $keyword), $keywords));
            }
        });
    }

    /** @return list<string> */
    private function affiliations(Contributor $author): array
    {
        return $author->affiliations->map(fn (Affiliation $affiliation) => ArticleMetadata::plain($affiliation->displayName($this->locale)))->filter()->unique()->values()->all();
    }

    private function orcid(Contributor $author): ?string
    {
        return $author->is_orcid_verified && preg_match('/(\d{4}-){3}\d{3}[\dX]$/D', (string) $author->orcid, $match) ? "https://orcid.org/$match[0]" : null;
    }

    /** DOAJ does not know all languages. */
    private function language(string $locale): ?string
    {
        $code = Languages::toBibliographic($locale);

        return $code !== null && in_array($code, once(fn () => $this->knownLanguages()), true) ? $code : null;
    }

    /** @return list<string> */
    private function knownLanguages(): array
    {
        preg_match_all('/enumeration value="([a-z]{3})"/', (string) file_get_contents(Schema::DIRECTORY.'/iso_639-2b.xsd'), $matches);

        return $matches[1];
    }

    /**
     * @template T
     *
     * @param  array<string, T>  $texts
     * @return array<string, T>
     */
    private function ownLanguageFirst(array $texts): array
    {
        return isset($texts[$this->locale]) ? [$this->locale => $texts[$this->locale], ...$texts] : $texts;
    }
}
