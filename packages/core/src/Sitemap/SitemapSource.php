<?php

namespace Pkp\Core\Sitemap;

use Carbon\CarbonInterface;
use Pkp\Core\Models\Context;

/** The lists of works that only this application has. Search engines learn the works themselves from the core. */
interface SitemapSource
{
    /** @return iterable<string, CarbonInterface|null> when it was changed last, if that is known, by the path below the address of the context */
    public function paths(Context $context): iterable;
}
