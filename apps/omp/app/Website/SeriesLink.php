<?php

namespace App\Website;

use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\Section as Series;

/** A series where a page names it, with the address of its own page. */
final readonly class SeriesLink
{
    public function __construct(
        public int $id,
        /** With its prefix, e.g. "The Green Books" */
        public string $title,
        /** With the subtitle too, e.g. "The Green Books: On Moss" */
        public string $fullTitle,
        public string $url,
        public ?string $onlineIssn,
        public ?string $printIssn,
    ) {}

    public static function to(Press $press, Series $series): self
    {
        return new self(
            id: $series->id,
            title: (string) $series->name(),
            fullTitle: implode(': ', array_filter([(string) $series->name(), (string) $series->getAttribute('subtitle')], filled(...))),
            url: url("$press->path/catalog/series/{$series->getAttribute('path')}"),
            onlineIssn: $series->getAttribute('online_issn'),
            printIssn: $series->getAttribute('print_issn'),
        );
    }
}
