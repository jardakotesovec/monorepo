<?php

namespace CitationStyles;

use Closure;
use DateTimeInterface;
use Illuminate\Support\Collection;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Queries\WorkPage;
use Pkp\Core\Support\Localized;

/** What is cited: a work, or a part of it that is cited by itself, such as a chapter. */
final readonly class Cited
{
    /**
     * @param  string  $title  as HTML
     * @param  Collection<int, Contributor>  $contributors  with their roles
     * @param  Closure(): string  $url  it is written without a language
     * @param  array<string, int>  $part  what the addresses of a citation have to say if it is not the whole work
     */
    public function __construct(
        public WorkPage $work,
        public KindOfWork $kind,
        public string $title,
        public Collection $contributors,
        public ?DateTimeInterface $date,
        public ?DateTimeInterface $firstDate,
        public ?string $doi,
        public Closure $url,
        /** Address of the version that readers see */
        public string $page,
        public Localized $abstract,
        public array $part = [],
    ) {}

    public static function work(WorkPage $work, KindOfWork $kind): self
    {
        $publication = $work->publication;

        return new self(
            work: $work,
            kind: $kind,
            title: $publication->fullTitle(),
            contributors: $publication->contributors,
            date: $publication->date_published ?? $kind->dateOf($publication),
            firstDate: $work->firstPublished,
            doi: $work->doi?->doi,
            // The work has one address, whichever version is cited: its title and date say which.
            url: fn () => ($work->submission->currentPublication ?? $publication)->url(),
            page: $publication->url(),
            abstract: $publication->abstract,
        );
    }
}
