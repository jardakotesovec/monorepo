<?php

namespace Pkp\Core\Search;

/** What can be searched of a work: its current version. */
final readonly class SearchDocument
{
    /** @param array<string, array{title: string, abstract: string, body: string, authors: string}> $texts by language, without markup */
    public function __construct(
        public int $submissionId,
        public int $publicationId,
        public int $contextId,
        public array $texts,
    ) {}
}
