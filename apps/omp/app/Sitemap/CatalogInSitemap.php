<?php

namespace App\Sitemap;

use Pkp\Core\Models\Context as Press;
use Pkp\Core\Queries\Works;
use Pkp\Core\Sitemap\SitemapSource;

/** The catalog of a press, its series, and the chapters that have a page of their own. */
final readonly class CatalogInSitemap implements SitemapSource
{
    public function __construct(private Works $works) {}

    public function paths(Press $press): iterable
    {
        yield 'catalog' => null;
        yield 'catalog/newReleases' => null;

        foreach ($press->sections()->orderBy('series_id')->get() as $series) {
            yield "catalog/series/{$series->getAttribute('path')}" => null;
        }

        foreach ($this->works->latest($press)->whereHas('chaptersWithPage')->with('chaptersWithPage')->lazy() as $book) {
            foreach ($book->chaptersWithPage as $chapter) {
                yield 'catalog/book/'.($book->url_path ?: $book->submission_id)."/chapter/{$chapter->sourceId()}" => $book->last_modified;
            }
        }
    }
}
