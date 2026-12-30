<?php

namespace Pkp\Core\Website;

use Illuminate\Support\Str;
use Pkp\Core\Files\PublicFiles;
use Pkp\Core\Identifiers\PublicIdentifiers;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Publications\WorkMetadata;
use Pkp\Core\Queries\WorkPage;

/**
 * What the page of a work tells search engines, whatever the work is. An application adds what only its works have, e.g. the
 * number of an issue. Google Scholar and Dublin Core only read the page of the current version, so that no work is found
 * twice.
 */
final readonly class WorkHead
{
    public function __construct(private PublicFiles $files, private PublicIdentifiers $identifiers) {}

    /** Whether the page has the tags of Google Scholar and Dublin Core. */
    public static function hasMetadata(WorkPage $work): bool
    {
        return $work->publication->isPublished() && $work->isCurrent();
    }

    public function of(WorkPage $work): Head
    {
        $publication = $work->publication;
        $current = $work->submission->currentPublication ?? $publication;
        $cover = $this->files->describe($work->submission->context, $publication->cover());

        $head = Head::page($publication->fullTitle())
            ->description($publication->plain_language_summary->best() ?: $publication->abstract->best())
            ->canonical(fn () => $current->url())
            ->image($cover['url'] ?? null, $cover['altText'] ?? null);

        if (! $publication->isPublished()) {
            return $head->noIndex();
        }

        if (self::hasMetadata($work)) {
            $metadata = new WorkMetadata($publication);
            $this->addScholar($head, $work, $metadata);
            $this->addDublinCore($head, $work, $metadata);
            $this->addIdentifiers($head, $work);
        }

        return $head;
    }

    /** https://scholar.google.com/intl/en/scholar/inclusion.html#indexing */
    private function addScholar(Head $head, WorkPage $work, WorkMetadata $metadata): void
    {
        $publication = $work->publication;
        $locale = $metadata->locale;
        $tag = Languages::toBcp47($locale);

        $head->meta('gs_meta_revision', '1.1')
            ->meta('citation_issn', $metadata->facts()->issns[0] ?? null);

        foreach ($publication->contributors as $contributor) {
            $head->meta('citation_author', $contributor->name($locale));

            foreach ($contributor->affiliations as $affiliation) {
                $head->meta('citation_author_institution', $affiliation->displayName($locale));
            }
        }

        $head->meta('citation_title', $publication->fullTitle($locale))
            ->meta('citation_language', $tag)
            ->meta('citation_doi', $work->doi?->doi)
            ->meta('citation_abstract_html_url', url()->forAnyLanguage(fn () => $publication->url()))
            ->meta('citation_abstract', $publication->abstract->in($locale), $tag);

        foreach ([...$metadata->terms('subjects')[$locale] ?? [], ...$metadata->terms('keywords')[$locale] ?? []] as $keyword) {
            $head->meta('citation_keywords', e($keyword), $tag);
        }

        foreach ($publication->citations as $citation) {
            $head->meta('citation_reference', $citation->raw_citation);
        }
    }

    /** Those beside the DOI, e.g. "citation_urn". */
    private function addIdentifiers(Head $head, WorkPage $work): void
    {
        foreach ($this->identifiers->of($work->publication, $work->submission->context) as $identifier) {
            $head->meta("citation_$identifier->name", $identifier->value)
                ->meta('DC.Identifier.'.Str::upper($identifier->name), $identifier->value);
        }
    }

    private function addDublinCore(Head $head, WorkPage $work, WorkMetadata $metadata): void
    {
        $publication = $work->publication;
        $submission = $work->submission;
        $locale = $metadata->locale;

        $head->link('schema.DC', 'http://purl.org/dc/elements/1.1/')
            ->meta('DC.Title', $publication->fullTitle($locale))
            ->meta('DC.Date.created', $publication->date_published?->toDateString())
            ->meta('DC.Date.dateSubmitted', $submission->date_submitted?->toDateString())
            ->meta('DC.Date.modified', $publication->last_modified?->toDateString())
            ->meta('DC.Identifier', $work->address())
            ->meta('DC.Identifier.pageNumber', $metadata->facts()->pages)
            ->meta('DC.Identifier.DOI', $work->doi?->doi)
            ->meta('DC.Identifier.URI', url()->forAnyLanguage(fn () => $publication->url()))
            ->meta('DC.Language', Languages::toBcp47($locale))
            ->meta('DC.Rights', $metadata->copyright())
            ->meta('DC.Rights', $publication->license_url)
            ->meta('DC.Source', $metadata->contextName())
            ->meta('DC.Source.ISSN', $metadata->facts()->issns[0] ?? null)
            ->meta('DC.Source.URI', url()->forAnyLanguage(fn () => url($submission->context->path)));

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
}
