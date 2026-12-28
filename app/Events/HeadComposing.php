<?php

namespace App\Events;

use App\Models\Journal;
use App\Website\Head;
use Illuminate\Foundation\Events\Dispatchable;

/** A public page is about to be shown. Listeners can add to its head. */
final readonly class HeadComposing
{
    use Dispatchable;

    public function __construct(
        public Head $head,
        /** Null on pages of the site. */
        public ?Journal $journal,
        /** Name of the route, e.g. "article.show". Null on an error page. */
        public ?string $page,
    ) {}
}
