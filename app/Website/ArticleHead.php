<?php

namespace App\Website;

use App\Files\PublicFiles;
use App\Identifiers\PublicIdentifiers;
use App\Localization\Languages;
use App\Models\Issue;
use App\Models\Publication;
use App\Oai\ArticleMetadata;
use App\Queries\ArticlePage;
use Closure;
use Illuminate\Support\Str;

/**
 * What the page of an article tells search engines. Google Scholar and Dublin
 * Core only read the page of the current version, so that no article is found
 * twice.
 */
final readonly class ArticleHead
{
    public function __construct(private PublicFiles $files, private PublicIdentifiers $identifiers) {}

    public function of(ArticlePage $article): Head
    {
        $publication = $article->publication;
        $current = $article->submission->currentPublication ?? $publication;
        $cover = $this->files->describe($article->submission->journal, $publication->cover());

        $head = Head::page($publication->fullTitle())
            ->description($publication->plain_language_summary->best() ?: $publication->abstract->best())
            ->canonical(fn () => $current->url())
            ->image($cover['url'] ?? null, $cover['altText'] ?? null)
            ->type('article');

        if (! $publication->isPublished()) {
            return $head->noIndex();
        }

        if ($article->isCurrent()) {
            $metadata = new ArticleMetadata($publication);
            $this->addScholar($head, $article, $metadata);
            $this->addDublinCore($head, $article, $metadata);
            $this->addIdentifiers($head, $article);
        }

        return $head;
    }

    /** https://scholar.google.com/intl/en/scholar/inclusion.html#indexing */
    private function addScholar(Head $head, ArticlePage $article, ArticleMetadata $metadata): void
    {
        $publication = $article->publication;
        $issue = $article->issue;
        $locale = $metadata->locale;
        $tag = Languages::toBcp47($locale);
        [$first, $last] = $publication->pageRange() ?? [$publication->article_number, null];

        $head->meta('gs_meta_revision', '1.1')
            ->meta('citation_journal_title', $metadata->journalName())
            ->meta('citation_journal_abbrev', $metadata->journalAbbreviation())
            ->meta('citation_issn', $metadata->issns()[0] ?? null);

        foreach ($publication->contributors as $contributor) {
            $head->meta('citation_author', $contributor->name($locale));

            foreach ($contributor->affiliations as $affiliation) {
                $head->meta('citation_author_institution', $affiliation->displayName($locale));
            }
        }

        $head->meta('citation_title', $publication->fullTitle($locale))
            ->meta('citation_language', $tag)
            ->meta('citation_date', $this->date($publication, $issue))
            ->meta('citation_volume', $issue?->shownVolume())
            ->meta('citation_issue', $issue?->shownNumber())
            ->meta('citation_firstpage', $first)
            ->meta('citation_lastpage', $last)
            ->meta('citation_doi', $article->doi?->doi)
            ->meta('citation_abstract_html_url', $this->withoutLanguage(fn () => $publication->url()))
            ->meta('citation_abstract', $publication->abstract->in($locale), $tag);

        foreach ([...$metadata->terms('subjects')[$locale] ?? [], ...$metadata->terms('keywords')[$locale] ?? []] as $keyword) {
            $head->meta('citation_keywords', e($keyword), $tag);
        }

        foreach ($article->galleys as $galley) {
            match ($galley->mimetype()) {
                'application/pdf' => $head->meta('citation_pdf_url', $this->withoutLanguage(fn () => $galley->downloadUrl())),
                'text/html' => $head->meta('citation_fulltext_html_url', $this->withoutLanguage(fn () => $galley->url())),
                default => null,
            };
        }

        foreach ($publication->citations as $citation) {
            $head->meta('citation_reference', $citation->raw_citation);
        }
    }

    /** Those beside the DOI, e.g. "citation_urn". */
    private function addIdentifiers(Head $head, ArticlePage $article): void
    {
        foreach ($this->identifiers->of($article->publication, $article->submission->journal) as $identifier) {
            $head->meta("citation_$identifier->name", $identifier->value)
                ->meta('DC.Identifier.'.Str::upper($identifier->name), $identifier->value);
        }
    }

    private function addDublinCore(Head $head, ArticlePage $article, ArticleMetadata $metadata): void
    {
        $publication = $article->publication;
        $submission = $article->submission;
        $issue = $article->issue;
        $locale = $metadata->locale;

        $head->link('schema.DC', 'http://purl.org/dc/elements/1.1/')
            ->meta('DC.Title', $publication->fullTitle($locale))
            ->meta('DC.Date.created', $publication->date_published?->toDateString())
            ->meta('DC.Date.dateSubmitted', $submission->date_submitted?->toDateString())
            ->meta('DC.Date.issued', $issue?->date_published?->toDateString())
            ->meta('DC.Date.modified', $publication->last_modified?->toDateString())
            ->meta('DC.Identifier', $article->address())
            ->meta('DC.Identifier.pageNumber', $publication->pages)
            ->meta('DC.Identifier.articleNumber', $publication->article_number)
            ->meta('DC.Identifier.DOI', $article->doi?->doi)
            ->meta('DC.Identifier.URI', $this->withoutLanguage(fn () => $publication->url()))
            ->meta('DC.Language', Languages::toBcp47($locale))
            ->meta('DC.Rights', $metadata->copyright())
            ->meta('DC.Rights', $publication->license_url)
            ->meta('DC.Source', $metadata->journalName())
            ->meta('DC.Source.ISSN', $metadata->issns()[0] ?? null)
            ->meta('DC.Source.Issue', $issue?->shownNumber())
            ->meta('DC.Source.Volume', $issue?->shownVolume())
            ->meta('DC.Source.URI', $this->withoutLanguage(fn () => url($submission->journal->path)))
            ->meta('DC.Type', 'Text.Serial.Journal')
            ->meta('DC.Type.articleType', $publication->section?->title->best($submission->journal->primary_locale));

        foreach ($publication->contributors as $contributor) {
            $head->meta('DC.Creator.PersonalName', $contributor->name($locale));
        }

        foreach ($metadata->formats() as $format) {
            $head->meta('DC.Format', $format);
        }

        $texts = [
            'DC.Title.Alternative' => array_diff_key($metadata->titles(), [$locale => true]),
            'DC.Description' => $metadata->abstracts(),
            'DC.Coverage' => $metadata->texts($publication->coverage),
            'DC.Type' => $metadata->texts($publication->type),
            'DC.Contributor.Sponsor' => $metadata->terms('supporting_agencies'),
            'DC.Subject' => array_merge_recursive($metadata->terms('subjects'), $metadata->terms('keywords')),
        ];

        foreach ($texts as $name => $values) {
            foreach ($values as $language => $contents) {
                foreach ((array) $contents as $content) {
                    // They are plain text already, in which "<" is a sign like others.
                    $head->meta($name, e($content), Languages::toBcp47($language));
                }
            }
        }
    }

    /** The day only if it is of the same year as the issue, which is what others cite. */
    private function date(Publication $publication, ?Issue $issue): ?string
    {
        $published = $publication->date_published;

        return match (true) {
            $published !== null && (blank($issue?->year) || (int) $issue->year === $published->year) => $published->format('Y/m/d'),
            filled($issue?->year) => (string) $issue->year,
            default => $issue?->date_published?->format('Y/m/d'),
        };
    }

    /** @param Closure(): string $url */
    private function withoutLanguage(Closure $url): string
    {
        return app('url')->forAnyLanguage($url);
    }
}
