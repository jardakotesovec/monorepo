<?php

namespace Pkp\Core\Sitemap;

use Carbon\CarbonInterface;

/** One address in a sitemap. */
final readonly class SitemapPage
{
    public function __construct(public string $url, public ?CarbonInterface $changed = null) {}
}
