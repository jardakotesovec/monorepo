<?php

namespace Pkp\Core\Identifiers;

/** An identifier that something has. */
final readonly class AssignedIdentifier
{
    public function __construct(
        /** E.g. "urn". */
        public string $name,
        public string $title,
        public string $value,
        public ?string $url,
    ) {}
}
