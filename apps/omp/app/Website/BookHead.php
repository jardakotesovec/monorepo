<?php

namespace App\Website;

use App\Publications\BookFacts;
use Pkp\Core\Publications\WorkMetadata;
use Pkp\Core\Queries\WorkPage;
use Pkp\Core\Website\Head;
use Pkp\Core\Website\WorkHead;

/** What the page of a book tells search engines: beside WorkHead, the publisher, the ISBNs and the files that everybody can read. */
final readonly class BookHead
{
    public function __construct(private WorkHead $head) {}

    public function of(WorkPage $book): Head
    {
        $head = $this->head->of($book)->type('book');

        if (! WorkHead::hasMetadata($book)) {
            return $head;
        }

        $metadata = new WorkMetadata($book->publication);
        $head->meta('citation_publisher', $metadata->contextName())
            ->meta('citation_publication_date', $book->publication->date_published?->toDateString())
            ->meta('DC.Type', 'Text.Book');

        foreach (BookFacts::isbns($book->publication) as $isbn) {
            $head->meta('citation_isbn', $isbn);
        }

        $formats = $book->publication->getRelationValue('publicationFormats')->keyBy('publication_format_id');

        foreach (url()->forAnyLanguage($metadata->files(...)) as $file) {
            // Those of a chapter belong to its own page.
            if ($file->isOpen && $file->file->getAttribute('chapter_id') === null) {
                match ($file->file->file?->mimetype) {
                    'application/pdf' => $head->meta('citation_pdf_url', $file->address),
                    // The page that shows it: the file itself would be saved.
                    'text/html' => $head->meta('citation_fulltext_html_url', url()->forAnyLanguage(fn () => $formats[$file->file->assoc_id]->fileUrl($file->file))),
                    'text/xml' => $head->meta('citation_fulltext_html_url', $file->address),
                    default => null,
                };
            }
        }

        return $head;
    }
}
