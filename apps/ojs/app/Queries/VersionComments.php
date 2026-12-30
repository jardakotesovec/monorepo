<?php

namespace App\Queries;

use Illuminate\Support\Collection;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\UserComment;

/** What readers wrote about one version of an article. */
final readonly class VersionComments
{
    /**
     * @param  Collection<int, UserComment>  $comments  the newest first
     * @param  int  $total  of all that the reader can see, also those that are not among them
     * @param  string|null  $moreUrl  of the page with more of them
     */
    public function __construct(
        public Publication $version,
        public Collection $comments,
        public int $total,
        public ?string $moreUrl,
    ) {}
}
