<?php

namespace Pkp\Core\Publications;

use Pkp\Core\Models\Model;

/** The answer of WorkFacts. Null and empty lists stand for what a work does not have. */
final readonly class WorkDescription
{
    /**
     * @param  string|null  $container  in what it appeared
     * @param  string|null  $volume  of the container
     * @param  string|null  $number  of the part of the volume
     * @param  list<string>  $issns  of the container, the one for online first
     * @param  Model|null  $part  of the container, if it has a DOI of its own
     */
    public function __construct(
        public ?string $container = null,
        public ?string $volume = null,
        public ?string $number = null,
        public ?string $pages = null,
        public array $issns = [],
        public ?Model $part = null,
    ) {}
}
