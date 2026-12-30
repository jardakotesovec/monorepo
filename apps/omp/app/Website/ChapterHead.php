<?php

namespace App\Website;

use App\Models\Chapter;
use App\Queries\ChapterPage;
use Pkp\Core\Files\PublicFiles;
use Pkp\Core\Identifiers\PublicIdentifiers;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Publications\WorkMetadata;
use Pkp\Core\Website\Head;
use Pkp\Core\Website\WorkHead;

/**
 * What the page of a chapter tells search engines. The chapter has a title, authors, a text, pages and a DOI of its own; its
 * press, its series and its keywords are those of the book. As with books, only the page of the current version has the tags.
 */
final readonly class ChapterHead
{
    public function __construct(private PublicFiles $pictures, private PublicIdentifiers $identifiers) {}

    public function of(ChapterPage $page): Head
    {
        $chapter = $page->chapter;
        $press = $page->book->submission->context;
        $cover = $this->pictures->describe($press, $chapter->publication->cover());
        $head = Head::page(e($chapter->fullTitle()))
            ->type('book')
            ->description($chapter->abstract->best())
            ->canonical(fn () => $page->currentUrl())
            ->image($cover['url'] ?? null, $cover['altText'] ?? null);

        if (! $chapter->publication->isPublished()) {
            return $head->noIndex();
        }

        if (WorkHead::hasMetadata($page->book)) {
            $metadata = new WorkMetadata($chapter->publication);
            $this->addScholar($head, $page, $metadata);
            $this->addDublinCore($head, $page, $metadata);

            foreach ($this->identifiers->of($chapter, $press) as $identifier) {
                $head->meta("citation_$identifier->name", $identifier->value)
                    ->meta('DC.Identifier.'.strtoupper($identifier->name), $identifier->value);
            }
        }

        return $head;
    }

    /** https://scholar.google.com/intl/en/scholar/inclusion.html#indexing */
    private function addScholar(Head $head, ChapterPage $page, WorkMetadata $metadata): void
    {
        $chapter = $page->chapter;
        $locale = $metadata->locale;
        $tag = Languages::toBcp47($locale);
        [$first, $last] = $this->pagesOf($chapter);

        $head->meta('gs_meta_revision', '1.1')
            ->meta('citation_title', e($chapter->fullTitle($locale)))
            ->meta('citation_inbook_title', $chapter->publication->fullTitle($locale))
            ->meta('citation_language', $tag)
            ->meta('citation_publication_date', $page->published()?->toDateString())
            ->meta('citation_firstpage', $first)
            ->meta('citation_lastpage', $last)
            ->meta('citation_doi', $page->doi?->doi)
            ->meta('citation_abstract_html_url', url()->forAnyLanguage(fn () => $chapter->url()))
            ->meta('citation_abstract', $chapter->abstract->in($locale), $tag)
            ->meta('citation_publisher', $metadata->contextName())
            ->meta('citation_issn', $metadata->facts()->issns[0] ?? null);

        foreach ($chapter->authors as $author) {
            $head->meta('citation_author', e($author->name($locale)));

            foreach ($author->affiliations as $affiliation) {
                $head->meta('citation_author_institution', e((string) $affiliation->displayName($locale)));
            }
        }

        foreach ($this->keywords($metadata)[$locale] ?? [] as $keyword) {
            $head->meta('citation_keywords', e($keyword), $tag);
        }

        foreach (url()->forAnyLanguage($metadata->files(...)) as $file) {
            if ($file->isOpen && $file->file->getAttribute('chapter_id') === $chapter->id && $file->file->file?->mimetype === 'application/pdf') {
                $head->meta('citation_pdf_url', $file->address);
            }
        }
    }

    private function addDublinCore(Head $head, ChapterPage $page, WorkMetadata $metadata): void
    {
        $chapter = $page->chapter;
        $locale = $metadata->locale;
        $press = $page->book->submission->context;

        $head->link('schema.DC', 'http://purl.org/dc/elements/1.1/')
            ->meta('DC.Title', e($chapter->fullTitle($locale)))
            ->meta('DC.Date.created', $page->published()?->toDateString())
            ->meta('DC.Identifier.pageNumber', $chapter->pages)
            ->meta('DC.Identifier.DOI', $page->doi?->doi)
            ->meta('DC.Identifier.URI', url()->forAnyLanguage(fn () => $chapter->url()))
            ->meta('DC.Language', Languages::toBcp47($locale))
            ->meta('DC.Rights', $metadata->copyright())
            ->meta('DC.Rights', $chapter->license_url ?? $chapter->publication->license_url)
            ->meta('DC.Source', $metadata->contextName())
            ->meta('DC.Source.URI', url()->forAnyLanguage(fn () => url($press->path)))
            ->meta('DC.Type', 'Text.Chapter');

        foreach ($chapter->authors as $author) {
            $head->meta('DC.Creator.PersonalName', e($author->name($locale)));
        }

        foreach ($metadata->texts($chapter->abstract) as $language => $abstract) {
            $head->meta('DC.Description', e($abstract), Languages::toBcp47($language));
        }

        foreach ($this->keywords($metadata) as $language => $keywords) {
            foreach ($keywords as $keyword) {
                $head->meta('DC.Subject', e($keyword), Languages::toBcp47($language));
            }
        }
    }

    /**
     * With the subjects, by language.
     *
     * @return array<string, list<string>>
     */
    private function keywords(WorkMetadata $metadata): array
    {
        return array_merge_recursive($metadata->terms('subjects'), $metadata->terms('keywords'));
    }

    /** @return array{string|null, string|null} */
    private function pagesOf(Chapter $chapter): array
    {
        $pages = preg_split('/\s*[-–—,;]\s*/u', trim((string) $chapter->pages), flags: PREG_SPLIT_NO_EMPTY) ?: [];

        return [$pages[0] ?? null, array_last($pages)];
    }
}
