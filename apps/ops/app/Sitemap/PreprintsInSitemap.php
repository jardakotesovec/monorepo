<?php

namespace App\Sitemap;

use Pkp\Core\Models\Context as Server;
use Pkp\Core\Sitemap\SitemapSource;

/** The list of all preprints of a server. */
final readonly class PreprintsInSitemap implements SitemapSource
{
    public function paths(Server $server): iterable
    {
        yield 'preprints' => null;
    }
}
