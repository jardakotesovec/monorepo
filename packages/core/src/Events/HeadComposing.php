<?php

namespace Pkp\Core\Events;

use Pkp\Core\Models\Context;
use Pkp\Core\Website\Head;

/** A public page is about to be shown. Listeners can add to its head. */
final readonly class HeadComposing
{
    public function __construct(
        public Head $head,
        /** Null on pages of the site. */
        public ?Context $context,
        /** Name of the route, e.g. "article.show". Null on an error page. */
        public ?string $page,
    ) {}
}
