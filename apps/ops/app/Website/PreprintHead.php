<?php

namespace App\Website;

use Pkp\Core\Publications\WorkMetadata;
use Pkp\Core\Queries\WorkPage;
use Pkp\Core\Website\Head;
use Pkp\Core\Website\WorkHead;
use Pkp\Galleys\Galley;

/** What the page of a preprint tells search engines: beside WorkHead, the server, the day and the galleys. */
final readonly class PreprintHead
{
    public function __construct(private WorkHead $head) {}

    public function of(WorkPage $preprint): Head
    {
        $head = $this->head->of($preprint)->type('article');

        if (! WorkHead::hasMetadata($preprint)) {
            return $head;
        }

        $publication = $preprint->publication;
        $head->meta('citation_publisher', new WorkMetadata($publication)->contextName())
            ->meta('citation_online_date', $publication->date_published?->format('Y/m/d'));

        foreach ($publication->galleys->filter(fn (Galley $galley) => $galley->isListed() && ! $galley->isSupplementary()) as $galley) {
            match ($galley->submissionFile?->file?->mimetype) {
                'application/pdf' => $head->meta('citation_pdf_url', url()->forAnyLanguage($galley->downloadUrl(...))),
                'text/html' => $head->meta('citation_fulltext_html_url', url()->forAnyLanguage($galley->url(...))),
                default => null,
            };
        }

        return $head;
    }
}
