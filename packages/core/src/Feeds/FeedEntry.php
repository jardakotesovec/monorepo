<?php

namespace Pkp\Core\Feeds;

use Carbon\CarbonInterface;

/** One article or announcement in a feed. */
final readonly class FeedEntry
{
    /**
     * @param  string  $url  of its page. Programs know it by this address
     * @param  string  $summary  HTML that is safe to show
     * @param  list<string>  $authors
     * @param  string|null  $byline  the authors in one line, for formats that have only one; null for their names
     * @param  list<FeedTerm>  $terms
     * @param  array{string, string}|null  $pages  the first and the last one
     */
    public function __construct(
        public string $title,
        public string $url,
        public CarbonInterface $published,
        public CarbonInterface $updated,
        public string $summary = '',
        public array $authors = [],
        public array $terms = [],
        public ?string $copyright = null,
        public ?string $licenseUrl = null,
        public ?string $doi = null,
        public ?array $pages = null,
        public ?string $byline = null,
    ) {}
}
