<?php

namespace Crossref\Ojs\Xml;

use Crossref\Xml\ContributorsXml;
use Crossref\Xml\FullText;
use Crossref\Xml\ReferencesXml;
use Crossref\Xml\WorkXml;
use Locale;
use Pkp\Core\Models\Publication;
use Pkp\Galleys\Galley;

/** The records of an article. */
final readonly class ArticleXml extends WorkXml
{
    public const array RELATIONS = [
        ...parent::RELATIONS, 'publications.issue.doi', 'publications.galleys.submissionFile.file', 'publications.galleys.submissionFile.genre',
        'reviewAssignments.reviewer', 'reviewAssignments.recommendation',
    ];

    protected function record(Publication $article): void
    {
        $journal = new JournalXml($this->submission->context, $this->xml);

        $this->xml->group('journal', [], function () use ($journal, $article) {
            $journal->metadata($article);
            $journal->issue($article->issue);
            $this->xml->group('journal_article', [
                'publication_type' => 'full_text', 'language' => Locale::getPrimaryLanguage($this->submission->locale),
            ], fn () => $this->article($article));
        });
    }

    private function article(Publication $article): void
    {
        $this->titles($article, most: 20);
        new ContributorsXml($this->xml, $this->submission->locale)->ofWork($article->contributors);
        $this->abstracts($article);

        if ($article->date_published !== null) {
            $this->elements->date('publication_date', $article->date_published, 'online');
        }

        $this->pages((string) $article->pages);

        if (filled($article->article_number)) {
            $this->xml->group('publisher_item', [], fn () => $this->xml->leaf('item_number', $article->article_number, ['item_number_type' => 'article_number']));
        }

        $earlier = $this->earlierThan($article);
        $crossmark = new CrossmarkXml($this->submission, $this->xml);

        if ($crossmark->isUsed()) {
            $crossmark->write($article, $earlier, fn () => $this->fundersAndLicence($article));
        } else {
            $this->fundersAndLicence($article);
        }

        $this->relations($article, array_map(fn (Publication $version) => ['isVersionOf', $version->doi->doi], $earlier));
        $this->elements->doi($article->doi, $article->addressForDoi(), fn () => $this->fullTexts($article));
        new ReferencesXml($this->xml)->write($article->citations);
        $this->components($article);
    }

    /** @return list<Publication> with DOIs of their own, the oldest first */
    private function earlierThan(Publication $article): array
    {
        $versions = $this->versions();

        return array_reverse(array_slice($versions, array_search($article, $versions, true) + 1));
    }

    /** The first range by its ends, others as they are. Crossref accepts no punctuation in the number of a page. */
    private function pages(string $pages): void
    {
        $ranges = preg_split('/\s*[,;]\s*/', preg_replace('/^\s*pp?\.?\s*(?=\d)/i', '', trim($pages)), flags: PREG_SPLIT_NO_EMPTY);
        [$first, $last] = [...preg_split('/\s*[-–—]\s*/u', $ranges[0] ?? ''), ''];

        if (! preg_match('/^[[:alnum:]]+$/D', $first) || ! preg_match('/^[[:alnum:]]*$/D', $last)) {
            return;
        }

        $this->xml->group('pages', [], fn () => $this->xml
            ->leaf('first_page', $first)
            ->leaf('last_page', $last)
            ->leaf('other_pages', implode(',', array_slice($ranges, 1))));
    }

    private function fullTexts(Publication $article): void
    {
        $this->collections($article->galleys->toBase()
            ->filter(fn (Galley $galley) => $galley->isListed() && ! $galley->isSupplementary())
            ->map(fn (Galley $galley) => new FullText(
                $this->fileAddress($article, $galley),
                (string) $galley->locale,
                $galley->isRemote() ? null : $galley->submissionFile?->file?->mimetype,
                $galley->isRemote(),
            )));
    }

    /** Supplementary files that have a DOI. */
    private function components(Publication $article): void
    {
        $components = $article->galleys->filter(fn (Galley $galley) => $galley->isSupplementary() && $galley->doi !== null);

        if ($components->isEmpty()) {
            return;
        }

        $this->xml->group('component_list', [], function () use ($article, $components) {
            foreach ($components as $galley) {
                $this->xml->group('component', ['parent_relation' => 'isPartOf'], function () use ($article, $galley) {
                    $name = $galley->submissionFile->name->best($galley->locale);

                    if (filled($name)) {
                        $this->xml->group('titles', [], fn () => $this->xml->leaf('title', $name));
                    }

                    $this->elements->doi($galley->doi, $this->fileAddress($article, $galley));
                });
            }
        });
    }

    /** The file itself, not its page. */
    private function fileAddress(Publication $article, Galley $galley): string
    {
        return str_replace('/article/view/', '/article/download/', $article->addressForDoi()).'/'.$galley->urlId();
    }
}
